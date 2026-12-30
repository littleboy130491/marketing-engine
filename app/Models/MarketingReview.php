<?php

namespace App\Models;

use App\Services\AdditionalFields;
use App\Services\Editorial;
use App\Services\ProfileLinks;
use App\Services\Strategy;
use App\Services\Taste;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Sunrice\Admin\Ai\TokenScope;

class MarketingReview extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['pending_key'];

    protected $casts = ['changes' => 'array', 'original' => 'array', 'approved' => 'array'];

    public const KINDS = ['business', 'prospects', 'competitors', 'campaigns', ...Editorial::KINDS];

    public static function rulesFor(string $kind, ?Model $record = null): array
    {
        if (in_array($kind, Editorial::KINDS, true)) {
            return Editorial::rules($kind);
        }
        if ($kind === 'campaigns') {
            return Campaign::draftRules();
        }
        if ($kind === 'business') {
            return ['name' => 'required|string|max:150', 'offer' => 'required|string|max:2000', 'audience' => 'required|string|max:2000', 'advantage' => 'nullable|string|max:2000', 'proof' => 'nullable|string|max:2000', 'market' => 'nullable|string|max:2000'] + Strategy::rules($kind) + ProfileLinks::rules() + AdditionalFields::rules();
        }
        $unique = fn ($key) => Rule::unique('accounts', $key)->where('kind', $kind)->ignore($record?->getKey());
        $fields = $kind === 'prospects' ? ['contact', 'condition', 'need', 'goal', 'strategy', 'channel'] : ['offer', 'strength', 'weakness', 'gap'];
        $rules = ['company' => ['required', 'string', 'max:200', $unique('company')], 'evidence' => 'nullable|string|max:20000'] + array_fill_keys($fields, 'nullable|string|max:3000') + Strategy::rules($kind) + ProfileLinks::rules() + AdditionalFields::rules();
        if ($kind === 'prospects') {
            $rules += ['email' => ['nullable', 'email', 'max:254', $unique('email')], 'stage' => ['required', Rule::in(Account::STAGES)]];
        }

        return $rules;
    }

    public static function target(string $kind, ?int $id, bool $lock = false): ?Model
    {
        $query = match ($kind) {
            'business' => Business::query(),
            'campaigns' => Campaign::query(),
            'insights', 'content_ideas' => Editorial::query($kind),
            'prospects','competitors' => Account::where('kind', $kind)
        };
        if ($lock) {
            $query->lockForUpdate();
        }
        $record = $id ? $query->find($id) : ($kind === 'business' ? $query->first() : null);
        if ($id && ! $record) {
            throw ValidationException::withMessages(['record_id' => 'Record not found for this type.']);
        }

        return $record;
    }

    public static function fields(string $kind): array
    {
        return array_filter(array_keys(self::rulesFor($kind)), fn ($key) => ! str_contains($key, '.'));
    }

    public static function snapshot(string $kind, ?Model $record): array
    {
        return $record?->only(self::fields($kind)) ?? [];
    }

    public static function version(array $values): string
    {
        ksort($values);

        return hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
    }

    private static function validateChanges(string $kind, ?Model $record, array $patch): array
    {
        if ($record instanceof Campaign && $record->launched_at) {
            throw ValidationException::withMessages(['record_id' => 'Launched campaigns are locked.']);
        }
        $rules = self::rulesFor($kind, $record);
        if (array_diff(array_keys($patch), self::fields($kind))) {
            throw ValidationException::withMessages(['changes' => 'Unknown or protected field.']);
        }
        if (isset($patch['stage']) && ! in_array($patch['stage'], ['New', 'Researching', 'Qualified'], true) && $patch['stage'] !== $record?->stage) {
            throw ValidationException::withMessages(['stage' => 'Only a person can mark a prospect contacted, won or archived.']);
        }
        foreach ($patch as $key => $value) {
            if (is_string($value)) {
                $patch[$key] = trim($value) === '' ? null : trim($value);
            }
        }
        if (isset($patch['email']) && is_string($patch['email'])) {
            $patch['email'] = strtolower($patch['email']);
        }
        if ($record instanceof Account && in_array($record->stage, ['Won', 'Archived']) && isset($patch['stage']) && $patch['stage'] !== $record->stage) {
            throw ValidationException::withMessages(['stage' => 'A person must reopen closed prospects.']);
        }
        if (! $record && $kind === 'prospects') {
            $patch += ['stage' => 'New'];
        }
        if (! $record && in_array($kind, Editorial::KINDS, true)) {
            $patch['status'] ??= Editorial::STATUSES[$kind][0];
        }
        if (is_array($patch['additional_fields'] ?? null)) {
            foreach ($patch['additional_fields'] as $i => $row) {
                if (is_array($row) && is_string($row['label'] ?? null)) {
                    $patch['additional_fields'][$i]['label'] = trim($row['label']);
                }
            }
        }
        Validator::make($patch + self::snapshot($kind, $record), $rules, [
            'lifespan.required' => 'Choose the type of knowledge first: Evergreen, Periodical or Situational.',
            'period_from.required_if' => 'Periodical insights need the period their data covers.',
            'period_to.required_if' => 'Periodical insights need the period their data covers.',
            'holds_while.required_if' => 'Situational insights need the condition they depend on.',
        ])->validate();
        if ($kind === 'insights') {
            Insight::checkReplacement($record?->id, $patch['supersedes_id'] ?? null);
        }

        return $patch;
    }

    public static function propose(string $kind, array $args): self
    {
        $record = self::target($kind, $args['record_id'] ?? null);
        $base = self::snapshot($kind, $record);
        if ($record && self::version($base) !== ($args['version'] ?? null)) {
            throw ValidationException::withMessages(['version' => 'Read the current record with marketing_records and supply its version.']);
        }
        $changes = self::validateChanges($kind, $record, $args['changes']);
        $changes = array_filter($changes, fn ($value, $key) => ($base[$key] ?? null) !== $value, ARRAY_FILTER_USE_BOTH);
        if (! $changes) {
            throw ValidationException::withMessages(['changes' => 'No changes to review.']);
        }
        $data = $changes + $base;
        $label = $data['company'] ?? $data['title'] ?? $data['name'];
        Taste::refuseRejected($kind, $record?->id, $label, $data, $changes);
        $key = self::pendingKey($kind, $record?->id, $label);
        $review = self::firstOrCreate(['pending_key' => $key], ['kind' => $kind, 'record_id' => $record?->id, 'subject' => $label, 'original' => $base, 'changes' => $changes, 'reason' => $args['reason'], 'agent' => app(TokenScope::class)->token?->name ?? 'Local MCP', 'author_id' => auth()->id()]);
        if (! $review->wasRecentlyCreated && $review->getAttribute('changes') != $changes) {
            throw ValidationException::withMessages(['changes' => "Review #{$review->id} is still pending. Check marketing_reviews before proposing another change."]);
        }

        return $review->refresh();
    }

    /** One pending proposal per record, or per name while there is no record yet. */
    private static function pendingKey(string $kind, ?int $recordId, string $label): string
    {
        return hash('sha256', $kind.'|'.($recordId ? 'id:'.$recordId : ($kind === 'business' ? 'new' : mb_strtolower($label))));
    }

    /** Takes a rejection back: the proposal waits for a decision again. */
    public function reopen(): void
    {
        DB::transaction(function () {
            $review = self::lockForUpdate()->findOrFail($this->id);
            if ($review->status !== 'rejected') {
                throw ValidationException::withMessages(['review' => 'Only rejected proposals can be moved back.']);
            }
            $key = self::pendingKey($review->kind, $review->record_id, $review->subject);
            if (self::where('pending_key', $key)->exists()) {
                throw ValidationException::withMessages(['review' => 'A newer proposal for the same record is waiting. Decide on that one first.']);
            }
            $review->fill(['status' => 'pending', 'pending_key' => $key, 'reviewer_id' => null, 'feedback' => null])->save();
        });
    }

    public function decide(array $input): void
    {
        DB::transaction(function () use ($input) {
            $review = self::lockForUpdate()->findOrFail($this->id);
            if ($review->status !== 'pending') {
                throw ValidationException::withMessages(['review' => 'Already reviewed.']);
            }
            if ($input['decision'] === 'approved') {
                $target = self::target($review->kind, $review->record_id, true);
                $original = $review->getAttribute('original');
                // Older proposals predate these nullable columns.
                if ($original) {
                    $original += ['additional_fields' => null];
                }
                if ($original && $review->kind === 'business') {
                    $original += ['preferences' => null];
                }
                if ($original && in_array($review->kind, ['business', 'prospects', 'competitors'], true)) {
                    $original += ['website' => null, 'links' => null];
                }
                if (self::version(self::snapshot($review->kind, $target)) !== self::version($original)) {
                    throw ValidationException::withMessages(['review' => 'The record changed. Return this proposal for revision to avoid overwriting newer work.']);
                }
                $edits = $input['changes'] ?? [];
                $editable = $review->getAttribute('changes') + ($review->kind === 'insights' ? array_fill_keys(Insight::VALIDITY, null) : []);
                if (array_diff_key($edits, $editable)) {
                    throw ValidationException::withMessages(['changes' => 'Only proposed fields can be adjusted here.']);
                }
                $values = self::validateChanges($review->kind, $target, $edits + $review->getAttribute('changes'));
                $target ??= match ($review->kind) {
                    'business' => new Business,
                    'campaigns' => new Campaign,
                    'insights' => new Insight,
                    'content_ideas' => new ContentIdea,
                    default => new Account(['kind' => $review->kind])
                };
                if ($target instanceof Business) {
                    $target->id = 1;
                }
                $target->fill($values);
                if ($target instanceof Account && $target->isDirty('email')) {
                    $target->consent = null;
                    $target->consented_at = null;
                }
                $target->save();
                $review->record_id = $target->id;
                $review->approved = $values;
            }
            $review->fill(['reviewer_id' => auth()->id(), 'pending_key' => null, 'status' => $input['decision'], 'feedback' => $input['feedback'] ?? null])->save();
        });
    }
}
