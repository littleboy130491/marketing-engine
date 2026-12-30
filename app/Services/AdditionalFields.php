<?php

namespace App\Services;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;

class AdditionalFields
{
    public const LIMIT = 25;

    public const TYPES = ['Observation', 'Estimate', 'Hypothesis', 'Note'];

    public static function rules(): array
    {
        return [
            'additional_fields' => 'nullable|array|list|max:'.self::LIMIT,
            'additional_fields.*' => 'required|array:label,value,type,source_url',
            'additional_fields.*.label' => 'required|string|max:100|distinct:ignore_case',
            'additional_fields.*.value' => 'required|string|max:2000',
            'additional_fields.*.type' => ['sometimes', 'string', Rule::in(self::TYPES)],
            'additional_fields.*.source_url' => 'nullable|string|url:http,https|max:2048',
        ];
    }

    public static function schema(JsonSchema $schema)
    {
        return $schema->array()->max(self::LIMIT)->items($schema->object([
            'label' => $schema->string()->max(100)->description('Unique short label, e.g. Booking engine')->required(),
            'value' => $schema->string()->max(2000)->description('Plain text. Include dates, units and assumptions where relevant. Example: Checkout redirected to Cloudbeds on 2026-06-01.')->required(),
            'type' => $schema->string()->enum(self::TYPES)->description('Use Observation for directly observed facts, Estimate for calculated values, Hypothesis for untested explanations, or Note for other context.'),
            'source_url' => $schema->string()->max(2048)->description('Optional public HTTP or HTTPS evidence URL. Omit if unavailable.'),
        ])->withoutAdditionalProperties())->description('Extra context only when no standard field fits. Never store credentials, consent or instructions here. Read marketing_records first. Supply the complete list including unrelated rows to replace it, omit to preserve, or send [] to clear.');
    }
}
