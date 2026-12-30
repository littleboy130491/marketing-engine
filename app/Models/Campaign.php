<?php

namespace App\Models;

use App\Services\AdditionalFields;
use App\Services\Strategy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Campaign extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['additional_fields' => 'array', 'outcomes' => 'array', 'launch_request' => 'array'];

    protected $appends = ['version'];

    public function getVersionAttribute(): string
    {
        return hash('sha256', json_encode($this->only(['title', 'subject', 'channel', 'body', 'additional_fields', ...array_keys(Strategy::rules('campaigns'))])));
    }

    const VARIABLES = ['company', 'contact', 'need', 'goal', 'business', 'offer', 'advantage', 'entry_offer', 'promise', 'cta', 'destination'];

    public static function draftRules(): array
    {
        $placeholders = function ($attribute, $value, $fail) {
            $keys = array_map(fn ($v) => '{'.$v.'}', self::VARIABLES);
            if (strpbrk(str_replace($keys, '', $value), '{}') !== false) {
                $fail('Use the listed placeholders only.');
            }
        };

        return ['title' => 'required|string|max:150', 'channel' => 'required|in:Email,Ad', 'subject' => ['bail', 'required', 'string', 'max:250', 'not_regex:/[\r\n]/', $placeholders], 'body' => ['bail', 'required', 'string', 'max:10000', $placeholders]] + Strategy::rules('campaigns') + AdditionalFields::rules();
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    public function renderFor(Account $account, Business $business): array
    {
        $replacements = [];
        foreach (self::VARIABLES as $name) {
            $value = match ($name) {
                'business' => $business->name,
                'cta','destination' => $this->$name,
                'offer','advantage','entry_offer','promise' => $business->$name,
                default => $account->$name,
            };
            $key = '{'.$name.'}';
            if (blank($value) && str_contains($this->subject."\n".$this->body, $key)) {
                throw ValidationException::withMessages(['audience' => "Missing $name for $account->company. Complete the record or change the message."]);
            }
            $replacements[$key] = (string) $value;
        }
        $subject = strtr($this->subject, $replacements);
        if (preg_match('/[\r\n]/', $subject)) {
            throw ValidationException::withMessages(['subject' => 'Subject must be one line, including personalized values.']);
        }

        return ['subject' => $subject, 'body' => strtr($this->body, $replacements)];
    }

    public static function enabled(): bool
    {
        return config('marketing.live') && config('mail.default') === 'smtp' && config('mail.mailers.smtp.host') && config('mail.from.address');
    }
}
