<?php

namespace App\Mcp;

class InsightBrief extends StrategyPrompt
{
    protected string $name = 'gather_insights';

    protected string $description = 'Gather evidence relevant to the business and propose actionable insights.';

    protected const TASK = 'Read marketing_docs and the business profile. Identify a decision or uncertainty for the target audience. Search existing insights using marketing_records, with history true to see earlier periods, before research_companies. Check the ones due for a check first: confirm, replace or archive them. Compare dated sources and contradictions, assess confidence, choose the lifespan and propose_insight with finding, relevance, links and one action to test. Flag gaps when evidence is limited.';
}
