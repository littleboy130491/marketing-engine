<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Account extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['additional_fields' => 'array', 'links' => 'array'];

    protected $appends = ['recommendation'];

    public function getRecommendationAttribute(): ?string
    {
        if ($this->kind !== 'prospects') {
            return null;
        }

        return match (true) {
            in_array($this->stage, ['Won', 'Archived']) => null,
            $this->fit === 'Mismatch' || $this->pain === 'No need' => 'Pause · poor fit',
            $this->funding === 'Unavailable' || $this->timing === 'Later' => 'Nurture · revisit timing',
            ! in_array($this->fit, ['Strong', 'Partial']) => 'Check customer fit',
            $this->pain !== 'Confirmed' || blank($this->need) => 'Verify the problem',
            ! in_array($this->authority, ['Decision maker', 'Influencer']) => 'Identify the buyer',
            ! in_array($this->timing, ['Within 30 days', '31–90 days']) => 'Confirm timing',
            $this->funding !== 'Available' => 'Confirm budget',
            $this->fit === 'Partial' => 'Review fit gaps',
            default => 'Prioritize conversation'
        };
    }

    const STAGES = ['New', 'Researching', 'Qualified', 'Contacted', 'Won', 'Archived'];

    public const PREVIEW_FIELDS = ['id', 'company', 'contact', 'email', 'need', 'goal', 'segment', 'fit', 'pain', 'funding'];

    public function reviewVersion(Business $business): string
    {
        return hash('sha256', json_encode([$this->only(self::PREVIEW_FIELDS), $business->only(['name', 'offer', 'advantage', 'entry_offer', 'promise'])]));
    }

    public function scopeEligible(Builder $query): void
    {
        $query->where('kind', 'prospects')->where('stage', 'Qualified')->where(fn ($q) => $q->whereNull('fit')->orWhere('fit', '!=', 'Mismatch'))
            ->where(fn ($q) => $q->whereNull('pain')->orWhere('pain', '!=', 'No need'))
            ->where(fn ($q) => $q->whereNull('funding')->orWhere('funding', '!=', 'Unavailable'))
            ->whereNotNull('email')->whereNotNull('consented_at')->whereNotIn('email', DB::table('suppressions')->select('email'));
    }
}
