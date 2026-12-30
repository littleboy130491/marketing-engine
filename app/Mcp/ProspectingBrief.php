<?php

namespace App\Mcp;

class ProspectingBrief extends StrategyPrompt
{
    protected string $name = 'prospect_research';

    protected string $description = 'Find promising companies and prepare qualification notes and follow-ups.';

    protected const TASK = 'Use research_companies to identify up to five matching companies. Verify their sites before recommending them. Compare the buying signal and cost of inaction with our fit and exclusion criteria. Cite sources in evidence. Keep inferred pain separate from confirmed pain. Identify gaps in decision access, timing and funding. Use propose_prospect with a suggested next action and follow-up date. Default to Researching when evidence is weak. Explain which prospect to prioritize and why.';
}
