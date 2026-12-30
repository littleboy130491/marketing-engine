<?php

return [
    // Only the marketing tools: Sunrice's general server at /mcp stays for tokens made by hand.
    'resources' => [
        'mcp/marketing' => [
            'name' => 'Marketing Engine',
            'ability' => 'marketing.assist',
            'read_only' => false, // marketing.assist doesn't end in .view, so a read-only token would be refused
            'can' => [
                'Read the business profile, prospects, competitors, campaigns and content',
                'Read the search, website, advertising and social media figures under Performance',
                'Research companies on the web, which uses your Tavily or Firecrawl credits',
                'Propose changes and drafts, which you approve in the chat or under Agent reviews',
                'Ask to send a campaign, which goes out only after you confirm it under Campaigns',
            ],
        ],
    ],
];
