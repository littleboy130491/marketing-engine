<?php

namespace App\Services;

use App\Models\Business;
use App\Models\MarketingReview;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** What the user's decisions say about what they want: keeps rejected work from coming back, and shows agents the pattern. */
class Taste
{
    /** For agents, at the start of their work. */
    public static function summary(): array
    {
        $rejected = MarketingReview::whereStatus('rejected');

        return [
            'how_to_use' => 'preferences are the user\'s own rules for what to propose. The decisions below show their taste: avoid what resembles rejected work, also under another name, and write the way they edit. When three or more decisions share a reason that preferences lack, propose adding it with propose_business and name the reviews.',
            'preferences' => Business::first()?->preferences,
            'rejected_total' => (clone $rejected)->count(),
            'rejected' => $rejected->latest('updated_at')->orderByDesc('id')->limit(30)->get()->map(fn (MarketingReview $review) => self::line($review) + ['why' => self::short($review->feedback) ?? 'No reason given'])->all(),
            'asked_to_change' => MarketingReview::whereStatus('returned')->whereNotNull('feedback')->latest('updated_at')->orderByDesc('id')->limit(40)->get()
                ->unique('feedback')->take(8)->map(fn (MarketingReview $review) => self::line($review) + ['feedback' => self::short($review->feedback)])->values()->all(),
            'edited_before_approving' => MarketingReview::whereStatus('approved')->latest('updated_at')->orderByDesc('id')->limit(40)->get()
                ->map(fn (MarketingReview $review) => self::line($review) + ['edits' => self::edits($review)])->filter(fn ($row) => $row['edits'])->take(8)->values()->all(),
        ];
    }

    /** Refuses what the user rejected before. Only they can take that back, under Reviews. */
    public static function refuseRejected(string $kind, ?int $recordId, string $subject, array $data, array $changes): void
    {
        $rejected = MarketingReview::whereStatus('rejected')->where('kind', $kind)->where('record_id', $recordId)->latest('id')->get()->first(function (MarketingReview $review) use ($kind, $recordId, $subject, $data, $changes) {
            $before = $review->getAttribute('changes');
            // For something that exists, or the one business profile, only the same change counts.
            if ($recordId || $kind === 'business') {
                return collect($changes)->every(fn ($value, $key) => array_key_exists($key, $before) && $before[$key] == $value);
            }

            return self::name($review->subject) === self::name($subject)
                || (filled($data['email'] ?? null) && ($before['email'] ?? null) === $data['email'])
                || self::sameSite($before['website'] ?? null, $data['website'] ?? null);
        });
        if ($rejected) {
            throw ValidationException::withMessages(['changes' => "The user rejected this before (review #{$rejected->id}: ".(self::short($rejected->feedback) ?? 'no reason given').'). Do not propose it again, also not under another name. If they ask for it now, they can move that review back to pending under Reviews.']);
        }
    }

    /** Marks search results that belong to a rejected company, so no more work goes into them. */
    public static function markRejected(array $results): array
    {
        $rejected = MarketingReview::whereStatus('rejected')->whereIn('kind', ['prospects', 'competitors'])->whereNull('record_id')->get();

        return array_map(function ($result) use ($rejected) {
            $match = $rejected->first(fn (MarketingReview $review) => self::sameSite($review->getAttribute('changes')['website'] ?? null, $result['website'] ?? null));

            return $match ? $result + ['rejected_before' => ['as' => $match->kind, 'why' => self::short($match->feedback) ?? 'No reason given']] : $result;
        }, $results);
    }

    private static function line(MarketingReview $review): array
    {
        return ['review_id' => $review->id, 'kind' => $review->kind, 'subject' => $review->subject];
    }

    private static function short(mixed $value, int $limit = 300): ?string
    {
        $text = is_string($value) || $value === null ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return trim($text) === '' ? null : Str::limit(Str::squish($text), $limit);
    }

    private static function edits(MarketingReview $review): array
    {
        $saved = $review->approved ?? [];

        return collect($review->getAttribute('changes'))->filter(fn ($value, $key) => array_key_exists($key, $saved) && $saved[$key] != $value)
            ->map(fn ($value, $key) => ['proposed' => self::short($value, 200), 'saved' => self::short($saved[$key], 200)])->take(5)->all();
    }

    /** Letters and digits only, so that case and punctuation make no difference. */
    private static function name(string $name): string
    {
        $plain = preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($name));

        return $plain === '' ? $name : $plain;
    }

    /** A rejected address without a path covers the whole site. With one, such as a social profile, only that page. */
    private static function sameSite(mixed $rejected, mixed $new): bool
    {
        if (! is_string($rejected) || ! is_string($new)) {
            return false;
        }
        $parts = fn (string $url) => [preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST))), rtrim(strtolower((string) parse_url($url, PHP_URL_PATH)), '/')];
        [$host, $path] = $parts($rejected);
        [$newHost, $newPath] = $parts($new);

        return $host !== '' && $host === $newHost && ($path === '' || $path === $newPath);
    }
}
