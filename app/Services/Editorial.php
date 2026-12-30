<?php

namespace App\Services;

use App\Models\ContentIdea;
use App\Models\Insight;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class Editorial
{
    public const KINDS = ['insights', 'content_ideas'];

    public const REQUIRED = [
        'insights' => ['title', 'finding', 'relevance', 'lifespan'],
        'content_ideas' => ['title', 'angle'],
    ];

    public const STATUSES = [
        'insights' => ['Active', 'Monitoring', 'Archived'],
        'content_ideas' => ['Backlog', 'In progress', 'Ready', 'Archived'],
    ];

    public const GROUPS = [
        'insights' => [
            'Business insight' => [
                'title' => ['Title', 'Name the signal in one sentence'],
                'finding' => ['Finding', 'What changed? Specify who, when and where. Separate observation from inference.', 'area'],
                'relevance' => ['Why it matters', 'Connect the finding to a business goal, opportunity or risk.', 'area'],
                'topic' => ['Topic', 'Customer friction, pricing, search demand…'],
                'segment' => ['Affected audience', 'Use the business segment when relevant'],
            ],
            'How long it holds' => [
                'lifespan' => ['Type of knowledge', 'Evergreen holds across periods. Periodical describes one period and is replaced by newer data. Situational holds only while a condition lasts.', ['Evergreen', 'Periodical', 'Situational']],
                'period_from' => ['Data from', 'First day the data covers. Required for Periodical.', 'date'],
                'period_to' => ['Data until', 'Last day the data covers. Required for Periodical.', 'date'],
                'holds_while' => ['True as long as', 'The condition, such as: Meta ads are paused. Required for Situational.'],
                'review_at' => ['Check again on', 'Leave out for the default: Evergreen 12 months after observation, Periodical 3 months after the period ends, Situational 1 month after observation.', 'date'],
                'supersedes_id' => ['Replaces insight', 'Saved ID of the older insight this one replaces. The old one is kept as history and no longer used. Never use a review ID.', 'insight'],
            ],
            'Evidence & response' => [
                'evidence' => ['Evidence and limitations', 'Cite dated observations and note missing data or conflicting sources.', 'area'],
                'observed_on' => ['Observation date', 'When the signal was observed', 'date'],
                'confidence' => ['Confidence', 'High for corroborated findings, low for weak evidence.', ['Low', 'Medium', 'High']],
                'recommendation' => ['Recommended action', 'What should we test, measure or investigate next?', 'area'],
                'status' => ['Status', 'Use Monitoring for signals that need more evidence.', self::STATUSES['insights']],
            ],
        ],
        'content_ideas' => [
            'Editorial brief' => [
                'title' => ['Working title', 'A concrete headline that promises a useful outcome'],
                'angle' => ['Angle and hook', 'Which audience question will this answer? What makes the answer distinctive?', 'area'],
                'insight_id' => ['Related insight', 'Optional saved insight ID from marketing_records. Never use a review ID.', 'insight'],
                'topic' => ['Content pillar', 'Guides, case studies, industry analysis…'],
                'segment' => ['Intended audience', 'Who should read or watch this?'],
                'objective' => ['Desired outcome', 'Define the audience action and how to measure it.', 'area'],
            ],
            'Production plan' => [
                'format' => ['Format', 'Article, carousel, short video…'],
                'channel' => ['Channel', 'Blog, LinkedIn, newsletter…'],
                'outline' => ['Outline', 'One point per line. Include examples, evidence and objections to address.', 'area'],
                'cta' => ['Call to action', 'Download the checklist'],
                'target_date' => ['Target date', 'Planning only. Does not schedule publishing.', 'date'],
                'status' => ['Status', 'Ready means the brief is ready for production.', self::STATUSES['content_ideas']],
            ],
        ],
    ];

    public static function rules(string $kind): array
    {
        $rules = Strategy::rules($kind);
        if ($kind === 'insights') {
            $rules['period_from'] .= '|required_if:lifespan,Periodical|required_with:period_to';
            $rules['period_to'] .= '|required_if:lifespan,Periodical|after_or_equal:period_from';
            $rules['holds_while'] .= '|required_if:lifespan,Situational';
        }
        foreach (self::REQUIRED[$kind] as $key) {
            $rules[$key] = str_replace('nullable', 'required', $rules[$key]);
        }

        return $rules + ProfileLinks::rules(true) + AdditionalFields::rules();
    }

    /** For choosing or naming a linked insight. */
    public static function insightOptions(): Collection
    {
        return Insight::with('successor')->orderBy('title')->get(['id', 'title', 'status', 'review_at'])
            ->map(fn (Insight $insight) => ['id' => $insight->id, 'title' => $insight->title, 'freshness' => $insight->freshness]);
    }

    public static function query(string $kind, array $filters = []): Builder
    {
        $query = match ($kind) {
            'insights' => Insight::query(),
            'content_ideas' => ContentIdea::query(),
        };
        if (filled($filters['search'] ?? null)) {
            $columns = $kind === 'insights' ? ['finding', 'relevance', 'evidence', 'recommendation'] : ['angle', 'outline', 'objective', 'channel', 'format'];
            $query->where(function (Builder $q) use ($columns, $filters) {
                foreach (['title', 'topic', 'segment', ...$columns] as $column) {
                    $q->orWhereLike($column, '%'.$filters['search'].'%');
                }
            });
        }
        foreach (['segment', 'status', 'topic'] as $key) {
            if (filled($filters[$key] ?? null)) {
                $query->where($key, $filters[$key]);
            }
        }
        if ($kind === 'insights') {
            match ($filters['show'] ?? null) {
                // Asking for the archived ones is asking for history.
                'in_use' => ($filters['status'] ?? null) === 'Archived' ? null : $query->inUse(),
                'due' => $query->due(),
                'history' => $query->whereNotIn('id', Insight::inUse()->select('id')),
                default => null,
            };
        }
        if ($kind === 'content_ideas' && isset($filters['insight_id'])) {
            $query->where('insight_id', $filters['insight_id']);
        }

        return $query;
    }
}
