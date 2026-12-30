<?php

return [
    'local_agent' => env('MARKETING_MCP_USER'),
    'firecrawl' => env('FIRECRAWL_API_KEY'),
    'tavily' => env('TAVILY_API_KEY'),
    'live' => env('MARKETING_LIVE_SEND', false),
];
