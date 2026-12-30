<?php

namespace App\Services;

use App\Models\GoogleConnection;
use App\Models\GoogleSource;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Everything said to Google: signing in, listing what the account can see, and reading daily figures. Read-only. */
class Google
{
    public const SCOPES = [
        'search_console' => 'https://www.googleapis.com/auth/webmasters.readonly',
        'analytics' => 'https://www.googleapis.com/auth/analytics.readonly',
    ];

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const MAX_PAGES = 4;

    /** Long lists are cut to the best rows of each day. */
    private const ROWS_PER_DAY = 500;

    private ?string $token = null;

    public static function oauthReady(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public static function serviceAccountReady(): bool
    {
        return filled($file = config('services.google.service_account')) && is_file($file);
    }

    public static function redirectUri(): string
    {
        return route('sunrice.admin.marketing.google.callback');
    }

    // --- Signing in

    public function consentUrl(string $state, string $verifier): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => self::redirectUri(),
            'response_type' => 'code',
            'scope' => implode(' ', ['openid', 'email', ...array_values(self::SCOPES)]),
            // Without these Google gives no refresh token, and the daily sync would stop after an hour.
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]);
    }

    public function connect(string $code, string $verifier): GoogleConnection
    {
        $answer = $this->tokenRequest([
            'grant_type' => 'authorization_code', 'code' => $code, 'code_verifier' => $verifier, 'redirect_uri' => self::redirectUri(),
            'client_id' => config('services.google.client_id'), 'client_secret' => config('services.google.client_secret'),
        ]);
        if (! array_intersect(self::SCOPES, explode(' ', $answer['scope'] ?? ''))) {
            throw new GoogleException('Google did not give access to Search Console or Analytics. Connect again and tick both boxes.');
        }
        if (empty($answer['refresh_token'])) {
            throw new GoogleException('Google did not allow access in the background. Connect again.');
        }
        // Straight from Google over TLS, so the claims need no signature check.
        $claims = json_decode(base64_decode(strtr(explode('.', $answer['id_token'] ?? '')[1] ?? '', '-_', '+/')) ?: '', true);

        return GoogleConnection::replace(['type' => 'oauth', 'email' => $claims['email'] ?? null, 'refresh_token' => $answer['refresh_token']]);
    }

    public function connectServiceAccount(): GoogleConnection
    {
        $this->token = $this->serviceAccountToken();

        return GoogleConnection::replace(['type' => 'service_account', 'email' => $this->serviceAccount()['client_email']]);
    }

    public function revoke(GoogleConnection $connection): void
    {
        if ($connection->refresh_token) {
            rescue(fn () => Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/revoke', ['token' => $connection->refresh_token]), report: false);
        }
    }

    private function token(): string
    {
        if ($this->token) {
            return $this->token;
        }
        $connection = GoogleConnection::first() ?? throw new GoogleException('Google is not connected.');
        try {
            $this->token = $connection->type === 'service_account' ? $this->serviceAccountToken() : $this->tokenRequest([
                'grant_type' => 'refresh_token', 'refresh_token' => $connection->refresh_token,
                'client_id' => config('services.google.client_id'), 'client_secret' => config('services.google.client_secret'),
            ])['access_token'];
        } catch (GoogleException $e) {
            $connection->update(['error' => $e->getMessage()]);
            throw $e;
        }
        if ($connection->error) {
            $connection->update(['error' => null]);
        }

        return $this->token;
    }

    private function serviceAccount(): array
    {
        $key = self::serviceAccountReady() ? json_decode((string) file_get_contents(config('services.google.service_account')), true) : null;

        return isset($key['client_email'], $key['private_key']) ? $key : throw new GoogleException('The service account key on the server is missing or not valid.');
    }

    private function serviceAccountToken(): string
    {
        $key = $this->serviceAccount();
        $encode = fn (array $part) => rtrim(strtr(base64_encode(json_encode($part, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
        $body = $encode(['alg' => 'RS256', 'typ' => 'JWT']).'.'.$encode(['iss' => $key['client_email'], 'scope' => implode(' ', self::SCOPES), 'aud' => self::TOKEN_URL, 'iat' => time(), 'exp' => time() + 3600]);
        if (! openssl_sign($body, $signature, $key['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new GoogleException('The service account key on the server is not valid.');
        }

        return $this->tokenRequest(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $body.'.'.rtrim(strtr(base64_encode($signature), '+/', '-_'), '=')])['access_token'];
    }

    private function tokenRequest(array $form): array
    {
        $response = $this->send(fn () => Http::asForm()->timeout(30)->post(self::TOKEN_URL, $form));
        if ($response->successful() && filled($response->json('access_token'))) {
            return $response->json();
        }
        throw new GoogleException(match ($response->json('error')) {
            'invalid_grant' => 'Google no longer accepts this connection. Connect again.',
            'invalid_client', 'unauthorized_client' => 'Google does not accept the client ID and secret on the server.',
            'redirect_uri_mismatch' => 'The redirect address is not registered in Google Cloud: '.self::redirectUri(),
            default => 'Google refused the sign-in ('.Str::limit((string) ($response->json('error') ?? $response->status()), 60).').',
        });
    }

    // --- Reading

    /** @return array{search_console: list<array{id: string, name: string}>, analytics: list<array{id: string, name: string}>, errors: list<string>} */
    public function options(): array
    {
        $found = ['search_console' => [], 'analytics' => [], 'errors' => []];
        // Someone may have access to only one of the two.
        try {
            foreach ($this->get('https://www.googleapis.com/webmasters/v3/sites')['siteEntry'] ?? [] as $site) {
                if ($site['permissionLevel'] !== 'siteUnverifiedUser') {
                    $found['search_console'][] = ['id' => $site['siteUrl'], 'name' => Str::after($site['siteUrl'], 'sc-domain:')];
                }
            }
        } catch (GoogleException $e) {
            $found['errors'][] = 'Search Console: '.$e->getMessage();
        }
        try {
            $page = null;
            do {
                $answer = $this->get('https://analyticsadmin.googleapis.com/v1beta/accountSummaries', array_filter(['pageSize' => 200, 'pageToken' => $page]));
                foreach ($answer['accountSummaries'] ?? [] as $account) {
                    foreach ($account['propertySummaries'] ?? [] as $property) {
                        $found['analytics'][] = ['id' => $property['property'], 'name' => $property['displayName'].' ('.$account['displayName'].')'];
                    }
                }
            } while ($page = $answer['nextPageToken'] ?? null);
        } catch (GoogleException $e) {
            $found['errors'][] = 'Analytics: '.$e->getMessage();
        }
        foreach (['search_console', 'analytics'] as $service) {
            usort($found[$service], fn ($a, $b) => strcasecmp($a['name'], $b['name']));
        }

        return $found;
    }

    /** Days are counted in this timezone, so a day is only read once it is over there. */
    public function timezone(string $service, string $id): string
    {
        return $service === 'search_console' ? 'America/Los_Angeles' : ($this->get('https://analyticsadmin.googleapis.com/v1beta/'.$id)['timeZone'] ?? 'UTC');
    }

    /** @return array<string, list<array<string, mixed>>> rows per report */
    public function daily(GoogleSource $source, string $from, string $to): array
    {
        return $source->service === 'search_console' ? $this->searchConsole($source->external_id, $from, $to) : $this->analytics($source->external_id, $from, $to);
    }

    private function searchConsole(string $site, string $from, string $to): array
    {
        $reports = [];
        foreach (['total' => ['date'], 'query' => ['date', 'query'], 'page' => ['date', 'page']] as $report => $dimensions) {
            $rows = [];
            for ($page = 0; $page < self::MAX_PAGES; $page++) {
                $batch = $this->post('https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($site).'/searchAnalytics/query',
                    ['startDate' => $from, 'endDate' => $to, 'dimensions' => $dimensions, 'rowLimit' => 25000, 'startRow' => $page * 25000])['rows'] ?? [];
                foreach ($batch as $row) {
                    $rows[] = ['date' => $row['keys'][0], 'label' => $row['keys'][1] ?? '', 'clicks' => (int) $row['clicks'], 'impressions' => (int) $row['impressions'], 'position' => (float) $row['position']];
                }
                if (count($batch) < 25000) {
                    break;
                }
            }
            $reports[$report] = $this->best($rows, ['clicks', 'impressions']);
        }

        return $reports;
    }

    private function analytics(string $property, string $from, string $to): array
    {
        $visits = ['sessions', 'engagedSessions', 'keyEvents'];
        $reports = [];
        foreach (['total' => [null, $visits], 'source' => ['sessionSourceMedium', $visits], 'landing' => ['landingPage', $visits], 'event' => ['eventName', ['keyEvents']]] as $report => [$dimension, $metrics]) {
            $body = [
                'dateRanges' => [['startDate' => $from, 'endDate' => $to]],
                'dimensions' => array_map(fn ($name) => ['name' => $name], array_filter(['date', $dimension])),
                'metrics' => array_map(fn ($name) => ['name' => $name], $metrics),
                'limit' => 100000,
            ];
            if ($report === 'event') {
                $body['metricFilter'] = ['filter' => ['fieldName' => 'keyEvents', 'numericFilter' => ['operation' => 'GREATER_THAN', 'value' => ['doubleValue' => 0]]]];
            }
            $rows = [];
            foreach ($this->post('https://analyticsdata.googleapis.com/v1beta/'.$property.':runReport', $body)['rows'] ?? [] as $row) {
                $value = array_combine($metrics, array_column($row['metricValues'], 'value'));
                $rows[] = [
                    'date' => preg_replace('/^(\d{4})(\d\d)(\d\d)$/', '$1-$2-$3', $row['dimensionValues'][0]['value']),
                    'label' => $row['dimensionValues'][1]['value'] ?? '',
                    'sessions' => isset($value['sessions']) ? (int) $value['sessions'] : null,
                    'engaged_sessions' => isset($value['engagedSessions']) ? (int) $value['engagedSessions'] : null,
                    'key_events' => (float) $value['keyEvents'],
                ];
            }
            $reports[$report] = $this->best($rows, ['sessions', 'key_events']);
        }

        return $reports;
    }

    private function best(array $rows, array $by): array
    {
        return collect($rows)->groupBy('date')->flatMap(fn ($day) => $day->sortBy(array_map(fn ($key) => [$key, 'desc'], $by))->take(self::ROWS_PER_DAY))->values()->all();
    }

    private function get(string $url, array $query = []): array
    {
        return $this->answer($this->send(fn () => Http::withToken($this->token())->timeout(60)->get($url, $query)));
    }

    private function post(string $url, array $body): array
    {
        return $this->answer($this->send(fn () => Http::withToken($this->token())->timeout(120)->post($url, $body)));
    }

    /** Tries again when Google is busy, not when it says no. */
    private function send(\Closure $request): Response
    {
        try {
            return retry(3, function () use ($request) {
                $response = $request();

                return $response->serverError() || $response->status() === 429 ? $response->throw() : $response;
            }, fn (int $attempt) => $attempt * 2000, fn (\Throwable $e) => $e instanceof RequestException || $e instanceof ConnectionException);
        } catch (RequestException $e) {
            return $e->response;
        } catch (ConnectionException) {
            throw new GoogleException('Google could not be reached. It is tried again at the next sync.');
        }
    }

    private function answer(Response $response): array
    {
        if ($response->successful()) {
            return $response->json() ?? [];
        }
        $reason = collect($response->json('error.details'))->pluck('reason')->filter()->first();
        throw new GoogleException(match (true) {
            $reason === 'SERVICE_DISABLED' => 'This API is not enabled in the Google Cloud project. Enable it, wait a few minutes and sync again.',
            $reason === 'ACCESS_TOKEN_SCOPE_INSUFFICIENT' => 'Access to this was not granted. Connect again and tick both boxes.',
            $response->status() === 401 => 'Google no longer accepts this connection. Connect again.',
            in_array($response->status(), [403, 404], true) => 'The connected account has no access to this.',
            $response->status() === 429 => 'The daily or hourly limit of Google is used up. It is tried again at the next sync.',
            default => 'Google answered with an error ('.$response->status().'). It is tried again at the next sync.',
        });
    }
}
