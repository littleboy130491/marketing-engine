<?php

namespace App\Mcp;

class InsightBrief extends StrategyPrompt
{
    protected string $name = 'gather_insights';

    protected string $description = 'Gather evidence relevant to the business and propose actionable insights.';

    protected const TASK = 'Read marketing_docs and the business profile. Identify a decision or uncertainty for the target audience. Search existing insights using marketing_records before research_companies. Compare dated sources and contradictions, assess confidence and propose_insight with finding, relevance, links and one action to test. Flag gaps when evidence is limited.';
}
