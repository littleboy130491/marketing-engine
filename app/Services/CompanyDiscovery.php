<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class CompanyDiscovery
{
    public const PROVIDERS = ['firecrawl' => 'Firecrawl', 'tavily' => 'Tavily'];

    public function available(): array
    {
        return array_filter(self::PROVIDERS, fn ($id) => filled(config("marketing.$id")), ARRAY_FILTER_USE_KEY);
    }

    public function run(string $provider, array $input): array
    {
        if (! isset($this->available()[$provider])) {
            throw ValidationException::withMessages(['provider' => 'Configure '.strtoupper($provider).'_API_KEY to use this provider.']);
        }

        $read = isset($input['url']);
        $tavily = $provider === 'tavily';
        if ($tavily) {
            $endpoint = 'https://api.tavily.com/'.($read ? 'extract' : 'search');
            $payload = $read
                ? ['urls' => [$input['url']], 'extract_depth' => 'basic', 'format' => 'markdown']
                : ['query' => $input['query'], 'search_depth' => 'basic', 'max_results' => 8];
        } else {
            $endpoint = 'https://api.firecrawl.dev/v2/'.($read ? 'scrape' : 'search');
            $payload = $read
                ? ['url' => $input['url'], 'formats' => ['markdown'], 'onlyMainContent' => true]
                : ['query' => $input['query'], 'limit' => 8];
        }

        try {
            $response = Http::acceptJson()->withToken(config("marketing.$provider"))
                ->connectTimeout(5)->timeout(35)->post($endpoint, $payload);
        } catch (ConnectionException) {
            throw ValidationException::withMessages(['query' => self::PROVIDERS[$provider].' is unreachable. Please retry.']);
        }

        if ($response->successful() && ($tavily || $response->json('success'))) {
            if ($read) {
                $text = $response->json($tavily ? 'results.0.raw_content' : 'data.markdown');
                if (is_string($text) && filled($text)) {
                    return ['research' => mb_substr($text, 0, 18000)];
                }
            } else {
                $rows = $response->json($tavily ? 'results' : 'data.web');
                if (is_array($rows)) {
                    $results = [];
                    foreach ($rows as $row) {
                        $url = $row['url'] ?? null;
                        if (! is_string($url) || ! preg_match('#^https?://#i', $url) || ! parse_url($url, PHP_URL_HOST)) {
                            continue;
                        }
                        $title = $row['title'] ?? null;
                        $snippet = $row[$tavily ? 'content' : 'description'] ?? '';
                        $results[] = [
                            'website' => $url,
                            'company' => mb_substr(is_string($title) && filled($title) ? $title : parse_url($url, PHP_URL_HOST), 0, 200),
                            'evidence' => is_string($snippet) ? mb_substr($snippet, 0, 2000) : '',
                        ];
                    }

                    return ['results' => $results];
                }
            }
        }

        throw ValidationException::withMessages(['query' => self::PROVIDERS[$provider].' could not complete the request. Check the URL, API key and credits, then retry.']);
    }
}
