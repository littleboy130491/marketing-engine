<?php

namespace App\Services;

use App\Models\PerformanceConnection;
use App\Models\PerformanceSource;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Everything said to Meta: checking a token, listing what it can see, and reading figures. Only GET requests. */
class Meta
{
    use AsksProvider;

    /** Asked for in the setup guide. Without one the rest still works. */
    public const PERMISSIONS = [
        'ads_read' => ['meta_ads', 'instagram'],
        'pages_show_list' => ['instagram', 'facebook'],
        'pages_read_engagement' => ['instagram', 'facebook'],
        'read_insights' => ['facebook'],
        'instagram_basic' => ['instagram'],
        'instagram_manage_insights' => ['instagram'],
    ];

    /** Days of Instagram and Facebook figures start at midnight here. */
    private const ZONE = 'America/Los_Angeles';

    /** Our column => Meta's name. Meta drops names now and then: a refused one is left empty, the others still arrive. */
    private const INSTAGRAM = ['views' => 'views', 'reach' => 'reach', 'interactions' => 'total_interactions', 'profile_views' => 'profile_views', 'clicks' => 'website_clicks', 'followers' => 'active_follower_count'];

    private const INSTAGRAM_POST = ['views' => 'views', 'reach' => 'reach', 'interactions' => 'total_interactions', 'shares' => 'shares', 'saves' => 'saved'];

    private const FACEBOOK = ['views' => 'page_media_view', 'reach' => 'page_total_media_view_unique', 'interactions' => 'page_post_engagements', 'profile_views' => 'page_views_total', 'followers' => 'page_follows'];

    private const FACEBOOK_POST = ['views' => 'post_media_view', 'reach' => 'post_total_media_view_unique', 'clicks' => 'post_clicks', 'likes' => 'post_reactions_by_type_total', 'activity' => 'post_activity_by_action_type'];

    private const TOO_MANY = [4, 17, 32, 613];

    private ?string $token = null;

    /** A new token on trial: its refusal says nothing about the one in use. */
    private bool $trying = false;

    /** @var array<string, string> per page */
    private array $pageTokens = [];

    /** @var array<string, true> names refused in this run */
    private array $refused = [];

    // --- Connecting

    public function connect(string $token): PerformanceConnection
    {
        $this->token = $token;
        $this->trying = true;
        $me = $this->get('me', ['fields' => 'id,name']);
        $granted = collect($this->get('me/permissions')['data'] ?? [])->where('status', 'granted')->pluck('permission');
        $missing = collect(self::PERMISSIONS)->keys()->diff($granted)->values();
        if (! $granted->contains('ads_read') && $missing->intersect(['pages_show_list', 'pages_read_engagement'])->isNotEmpty()) {
            throw new SourceException('This token cannot read ads, Instagram or Facebook. Make a new one with the permissions in the guide.');
        }
        $expires = rescue(fn () => $this->get('debug_token', ['input_token' => $token])['data']['expires_at'] ?? null, report: false);

        return PerformanceConnection::replace('meta', ['type' => 'token', 'email' => $me['name'] ?? null, 'secret' => $token,
            'expires_on' => $expires ? CarbonImmutable::createFromTimestamp($expires)->toDateString() : null, 'missing' => $missing->implode(', ') ?: null]);
    }

    /** The token stays valid at Meta: only its owner can withdraw it there. */
    public function revoke(PerformanceConnection $connection): void {}

    /** @return array<string, list<array<string, mixed>>> id and name per service, and errors */
    public function options(): array
    {
        $found = ['meta_ads' => [], 'instagram' => [], 'facebook' => [], 'errors' => []];
        // Someone may have access to only one of them.
        try {
            foreach ($this->all('me/adaccounts', ['fields' => 'account_id,name,currency,timezone_name']) as $account) {
                $found['meta_ads'][] = ['id' => $account['account_id'], 'name' => ($account['name'] ?? 'Ad account').' ('.$account['account_id'].')', 'currency' => $account['currency'] ?? null, 'timezone' => $account['timezone_name'] ?? 'UTC'];
            }
        } catch (SourceException $e) {
            $found['errors'][] = 'Meta Ads: '.$e->getMessage();
        }
        try {
            foreach ($this->all('me/accounts', ['fields' => 'id,name,instagram_business_account{id,username}']) as $page) {
                $found['facebook'][] = ['id' => $page['id'], 'name' => $page['name'], 'timezone' => self::ZONE];
                if ($instagram = $page['instagram_business_account'] ?? null) {
                    $found['instagram'][] = ['id' => $instagram['id'], 'name' => '@'.($instagram['username'] ?? $instagram['id']), 'timezone' => self::ZONE];
                }
            }
        } catch (SourceException $e) {
            $found['errors'][] = 'Facebook and Instagram: '.$e->getMessage();
        }

        return $found;
    }

    // --- Reading

    /** @return array<string, list<array<string, mixed>>> rows per report */
    public function daily(PerformanceSource $source, string $from, string $to): array
    {
        return match ($source->service) {
            'meta_ads' => $this->ads($source->external_id, $from, $to),
            'instagram' => ['total' => $this->instagram($source->external_id, $from, $to)],
            'facebook' => ['total' => $this->facebook($source->external_id, $from, $to)],
        };
    }

    private function ads(string $account, string $from, string $to): array
    {
        $figures = 'spend,impressions,inline_link_clicks';
        $insights = fn (string $level, string $fields) => $this->all("act_$account/insights", [
            'level' => $level, 'fields' => $fields, 'time_increment' => 1, 'time_range' => json_encode(['since' => $from, 'until' => $to]),
            'use_unified_attribution_setting' => 'true', // the same numbers as Ads Manager
        ], 500);
        $row = fn (array $data, string $label, float $results) => ['date' => $data['date_start'], 'label' => $label, 'cost' => (float) ($data['spend'] ?? 0),
            'clicks' => (int) ($data['inline_link_clicks'] ?? 0), 'impressions' => (int) ($data['impressions'] ?? 0), 'conversions' => $results];
        $reports = ['total' => [], 'campaign' => [], 'ad' => [], 'result' => [], 'action' => []];
        $results = [];
        foreach (['campaign' => 'campaign_name', 'ad' => 'ad_name,campaign_name'] as $level => $names) {
            foreach ($insights($level, "$names,$figures,results") as $data) {
                $sum = 0;
                // What counts as a result depends on the goal of the campaign: a chat, a lead, a click.
                foreach ($data['results'] ?? [] as $result) {
                    $value = (float) ($result['values'][0]['value'] ?? 0);
                    $sum += $value;
                    if ($level === 'campaign' && $value) {
                        $kind = Str::after($result['indicator'] ?? 'unknown', ':');
                        $results[$data['date_start']][$kind] = ($results[$data['date_start']][$kind] ?? 0) + $value;
                    }
                }
                $reports[$level][] = $row($data, $level === 'ad' ? "{$data['ad_name']} ({$data['campaign_name']})" : $data['campaign_name'], $sum);
            }
        }
        foreach ($results as $date => $kinds) {
            foreach ($kinds as $kind => $value) {
                $reports['result'][] = ['date' => $date, 'label' => $kind, 'conversions' => $value];
            }
        }
        foreach ($insights('account', "$figures,actions") as $data) {
            $reports['total'][] = $row($data, '', array_sum($results[$data['date_start']] ?? []));
            foreach ($data['actions'] ?? [] as $action) {
                $reports['action'][] = ['date' => $data['date_start'], 'label' => $action['action_type'], 'conversions' => (float) $action['value']];
            }
        }
        foreach (['campaign', 'ad'] as $report) {
            $reports[$report] = $this->best($reports[$report], ['cost', 'impressions']);
        }

        return $reports;
    }

    /** One request a day: these figures only come as a total over the range asked for. */
    private function instagram(string $account, string $from, string $to): array
    {
        $rows = [];
        for ($day = CarbonImmutable::parse($from, self::ZONE); $day->toDateString() <= $to; $day = $day->addDay()) {
            $answer = $this->insights("$account/insights", self::INSTAGRAM, ['period' => 'day', 'metric_type' => 'total_value', 'since' => $day->getTimestamp(), 'until' => $day->addDay()->getTimestamp() - 1]);
            $values = array_map(fn ($metric) => $metric['total_value']['value'] ?? null, $answer);
            if (array_filter($values, fn ($value) => $value !== null)) {
                $rows[] = ['date' => $day->toDateString()] + $values;
            }
        }

        return $rows;
    }

    private function facebook(string $page, string $from, string $to): array
    {
        $rows = [];
        // The figures of a day are stamped with the midnight that ends it. A day more on both sides, cut off again below.
        $answer = $this->insights("$page/insights", self::FACEBOOK, ['period' => 'day', 'since' => CarbonImmutable::parse($from)->subDay()->toDateString(), 'until' => CarbonImmutable::parse($to)->addDays(2)->toDateString()], $this->pageToken($page));
        foreach ($answer as $column => $metric) {
            foreach ($metric['values'] ?? [] as $value) {
                $date = CarbonImmutable::parse($value['end_time'])->setTimezone(self::ZONE)->subDay()->toDateString();
                if ($date >= $from && $date <= $to && is_numeric($value['value'] ?? null)) {
                    $rows[$date] ??= ['date' => $date];
                    $rows[$date][$column] = (int) $value['value'];
                }
            }
        }

        return array_values(array_map(fn ($row) => $row + array_fill_keys(array_keys(self::FACEBOOK), null), $rows));
    }

    /**
     * Posts since a day, newest first, with their figures so far. One request each, so those that $skip knows are left out.
     *
     * @return iterable<array<string, mixed>>
     */
    public function posts(PerformanceSource $source, string $since, callable $skip): iterable
    {
        $instagram = $source->service === 'instagram';
        $token = $instagram ? null : $this->pageToken($source->external_id);
        $list = $instagram
            ? $this->all($source->external_id.'/media', ['fields' => 'id,caption,media_type,media_product_type,permalink,timestamp,like_count,comments_count'])
            : $this->all($source->external_id.'/published_posts', ['fields' => 'id,message,created_time,permalink_url,status_type,shares', 'since' => $since], 100, $token);
        foreach ($list as $post) {
            $published = CarbonImmutable::parse($post[$instagram ? 'timestamp' : 'created_time'])->utc();
            if ($published->toDateString() < $since) {
                break;
            }
            if ($skip($post['id'], $published)) {
                continue;
            }
            $figures = array_map(
                fn ($metric) => $metric['values'][0]['value'] ?? $metric['total_value']['value'] ?? null,
                $this->insights($post['id'].'/insights', $instagram ? self::INSTAGRAM_POST : self::FACEBOOK_POST, $instagram ? [] : ['period' => 'lifetime'], $token, perObject: true));
            yield ['external_id' => $post['id'], 'published_at' => $published] + ($instagram ? [
                'type' => strtolower(($post['media_product_type'] ?? '') === 'REELS' ? 'reel' : ($post['media_type'] ?? 'post')), 'text' => $post['caption'] ?? null, 'url' => $post['permalink'] ?? null,
                'likes' => $post['like_count'] ?? null, 'comments' => $post['comments_count'] ?? null,
            ] + $figures : $this->facebookPost($post, $figures));
        }
    }

    private function facebookPost(array $post, array $figures): array
    {
        // Both come as counts per kind, and as an empty list when there are none.
        $likes = is_array($figures['likes']) ? array_sum($figures['likes']) : null;
        $comments = is_array($figures['activity']) ? ($figures['activity']['comment'] ?? 0) : null;
        $shares = $post['shares']['count'] ?? (is_array($figures['activity']) ? ($figures['activity']['share'] ?? 0) : null);

        return ['type' => $post['status_type'] ?? 'post', 'text' => $post['message'] ?? null, 'url' => $post['permalink_url'] ?? null,
            'views' => $figures['views'], 'reach' => $figures['reach'], 'clicks' => $figures['clicks'], 'likes' => $likes, 'comments' => $comments, 'shares' => $shares,
            'interactions' => $likes === null && $comments === null ? null : $likes + $comments + $shares];
    }

    /**
     * Meta refuses the whole request for one name it doesn't know, so then each is asked by itself.
     *
     * @param  array<string, string>  $metrics
     * @return array<string, array<string, mixed>|null> per column
     */
    private function insights(string $path, array $metrics, array $query, ?string $token = null, bool $perObject = false): array
    {
        $ask = function (array $names) use ($path, $query, $token) {
            $answer = $this->get($path, ['metric' => implode(',', $names)] + $query, $token)['data'] ?? [];

            return collect($answer)->keyBy('name')->all();
        };
        $names = array_values(array_filter($metrics, fn ($name) => ! isset($this->refused[$name])));
        try {
            $found = $names ? $ask($names) : [];
        } catch (SourceException $e) {
            if ($e->getCode() !== 100) {
                throw $e;
            }
            $found = [];
            foreach ($names as $name) {
                try {
                    $found += $ask([$name]);
                } catch (SourceException $e) {
                    if ($e->getCode() !== 100) {
                        throw $e;
                    }
                    // One old post may lack a figure that others have.
                    if (! $perObject) {
                        $this->refused[$name] = true;
                    }
                }
            }
            if (! $found && ! $perObject) {
                throw new SourceException('Meta knows none of the figures asked for. This app needs an update.');
            }
        }

        return array_map(fn ($name) => $found[$name] ?? null, $metrics);
    }

    // --- Talking to Meta

    private function token(): string
    {
        return $this->token ??= PerformanceConnection::for('meta')?->secret ?? throw new SourceException('Meta is not connected.');
    }

    /** Page figures need the page's own token. It is asked for each run and not stored. */
    private function pageToken(string $page): string
    {
        return $this->pageTokens[$page] ??= $this->get($page, ['fields' => 'access_token'])['access_token']
            ?? throw new SourceException('The connected user may not see the performance of this page. Give it that access in Meta Business settings.');
    }

    /** @return iterable<array<string, mixed>> */
    private function all(string $path, array $query, int $limit = 100, ?string $token = null): iterable
    {
        do {
            $answer = $this->get($path, $query + ['limit' => $limit], $token);
            yield from $answer['data'] ?? [];
            // The ready-made "next" address holds the token, so only its cursor is used.
            $query['after'] = $answer['paging']['cursors']['after'] ?? null;
        } while (isset($answer['paging']['next']) && $query['after']);
    }

    private function get(string $path, array $query = [], ?string $token = null): array
    {
        $response = $this->send(fn () => Http::withToken($token ?? $this->token())->timeout(120)->get('https://graph.facebook.com/'.config('services.meta.version').'/'.$path, $query));
        if ($response->successful() && ! $response->json('error')) {
            return $response->json() ?? [];
        }
        throw $this->refusal($response);
    }

    private function refusal(Response $response): SourceException
    {
        $code = (int) $response->json('error.code');
        if ($code === 190) {
            $message = 'Meta no longer accepts this token. Make a new one and connect again.';
            if (! $this->trying) {
                PerformanceConnection::for('meta')?->update(['error' => $message]);
            }

            return new SourceException($message, $code);
        }

        return new SourceException(match (true) {
            in_array($code, self::TOO_MANY, true) || ($code >= 80000 && $code <= 80014) => 'The hourly limit of Meta is used up. The rest is read at the next sync.',
            $code === 2635 => 'This version of the Meta API is retired. Set a newer META_API_VERSION on the server.',
            $code === 10 || ($code >= 200 && $code <= 299) => 'The token has no permission for this. Check its permissions and the assets given to the system user.',
            $code === 100 => 'Meta did not understand the request, or the connected user cannot see this account.',
            default => 'Meta answered with an error ('.($code ?: $response->status()).'). It is tried again at the next sync.',
        }, $code);
    }
}
