<?php

namespace App\Services;

use Illuminate\Validation\Rule;

class ProfileLinks
{
    public const TYPES = ['Website', 'Google Business Profile', 'LinkedIn', 'Instagram', 'Facebook', 'TikTok', 'YouTube', 'X', 'Threads', 'Pinterest', 'WhatsApp', 'Marketplace', 'Other'];

    public const REFERENCES = ['Source', 'Document', 'Dataset', 'Reference', 'Draft', 'Asset', 'Other'];

    public const LIMIT = 50;

    public static function rules(bool $references = false): array
    {
        return ($references ? [] : ['website' => 'nullable|url:http,https|max:2048']) + [
            'links' => 'nullable|array|list|max:'.self::LIMIT,
            'links.*' => 'required|array:type,url,label',
            'links.*.type' => ['required', 'string', Rule::in($references ? self::REFERENCES : self::TYPES)],
            'links.*.url' => 'required|string|url:http,https|max:2048|distinct:strict|different:website',
            'links.*.label' => 'nullable|string|max:100',
        ];
    }
}
