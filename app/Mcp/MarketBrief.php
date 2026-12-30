<?php

namespace App\Mcp;

class MarketBrief extends StrategyPrompt
{
    protected string $name = 'market_brief';

    protected string $description = 'Research the business and competitors, then draft a differentiated positioning brief.';

    protected const TASK = 'Use research_companies to read the business site and compare up to three direct alternatives. For each, summarize audience, promise, proof, pricing, channel, conversion path and a counter-move. Use propose_competitor. Identify one underserved segment, exclusions, buying signals, decision maker, strongest objection and a low-risk offer. Propose a business profile with propose_business. Leave unknown economics blank and ask only for essential missing facts.';
}
