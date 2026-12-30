<?php

namespace App\Services;

use App\Models\ContentIdea;
use App\Models\Insight;
use Illuminate\Database\Eloquent\Builder;

class Editorial
{
    public const KINDS = ['insights', 'content_ideas'];

    public const REQUIRED = [
        'insights' => ['title', 'finding', 'relevance'],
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
        foreach (self::REQUIRED[$kind] as $key) {
            $rules[$key] = str_replace('nullable', 'required', $rules[$key]);
        }

        return $rules + ProfileLinks::rules(true) + AdditionalFields::rules();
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
        if ($kind === 'content_ideas' && isset($filters['insight_id'])) {
            $query->where('insight_id', $filters['insight_id']);
        }

        return $query;
    }
}
