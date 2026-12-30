<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * A finding stays stored forever, but isn't true forever. "In use" means neither archived nor replaced by a newer
 * insight. An insight past its check date is still in use: it is marked as unconfirmed, not hidden.
 */
class Insight extends Model
{
    /** How long each kind is trusted before someone should check it again, in months. */
    public const CHECK_MONTHS = ['Evergreen' => 12, 'Periodical' => 3, 'Situational' => 1];

    /** A reviewer may fill these in even if the agent left them out. */
    public const VALIDITY = ['lifespan', 'period_from', 'period_to', 'holds_while'];

    protected $guarded = ['id'];

    protected $casts = ['links' => 'array', 'additional_fields' => 'array', 'supersedes_id' => 'integer'];

    protected static function booted(): void
    {
        static::saving(function (self $insight) {
            self::checkReplacement($insight->id, $insight->supersedes_id);
            if (! $insight->lifespan) {
                return;
            }
            // Set for the person, unless they chose a date; again when what it is based on changes.
            if (! $insight->review_at || ($insight->exists && $insight->isDirty(['lifespan', 'period_to']) && ! $insight->isDirty('review_at'))) {
                $from = $insight->lifespan === 'Periodical' ? $insight->period_to : $insight->observed_on;
                $insight->review_at = $insight->checkDate($from ? Carbon::parse($from) : today());
            }
        });
    }

    /** An insight can't replace itself, directly or in a circle: all of them would drop out of use. */
    public static function checkReplacement(?int $id, mixed $replaces): void
    {
        for ($seen = []; $id && $replaces && ! in_array($replaces, $seen); $replaces = self::whereKey($replaces)->value('supersedes_id')) {
            if ((int) $replaces === $id) {
                throw ValidationException::withMessages(['supersedes_id' => 'An insight cannot replace itself or one that already replaced it.']);
            }
            $seen[] = $replaces;
        }
    }

    /** A person checked it and it still holds. */
    public function confirm(): void
    {
        $this->update(['review_at' => $this->checkDate(today())]);
    }

    private function checkDate(Carbon $from): string
    {
        return $from->copy()->addMonthsNoOverflow(self::CHECK_MONTHS[$this->lifespan] ?? 3)->toDateString();
    }

    /** The newer insight that replaced this one. */
    public function successor(): HasOne
    {
        return $this->hasOne(self::class, 'supersedes_id')->select(['id', 'supersedes_id', 'title']);
    }

    protected function freshness(): Attribute
    {
        return Attribute::get(fn () => match (true) {
            $this->successor !== null => 'Replaced',
            $this->status === 'Archived' => 'Archived',
            $this->review_at !== null && $this->review_at <= today()->toDateString() => 'Due for a check',
            default => 'Current',
        });
    }

    public function scopeInUse(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('status')->orWhere('status', '!=', 'Archived'))->whereDoesntHave('successor');
    }

    public function scopeDue(Builder $query): void
    {
        $query->inUse()->where('review_at', '<=', today()->toDateString());
    }
}
