<?php

return [
    // Only the marketing tools: Sunrice's general server at /mcp stays for tokens made by hand.
    'resources' => [
        'mcp/marketing' => [
            'name' => 'Marketing Engine',
            'ability' => 'marketing.assist',
            'read_only' => false, // the tools only read and propose; none is marked #[IsReadOnly]
            'can' => [
                'Read the business profile, prospects, competitors, campaigns and content',
                'Research companies on the web, which uses your Tavily or Firecrawl credits',
                'Propose changes and drafts, which you approve under Agent reviews',
                'Ask to send a campaign, which goes out only after you confirm it under Campaigns',
            ],
        ],
    ],
];
