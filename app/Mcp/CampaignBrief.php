<?php

namespace App\Mcp;

class CampaignBrief extends StrategyPrompt
{
    protected string $name = 'campaign_experiment';

    protected string $description = 'Analyze performance and propose the next measurable campaign.';

    protected const TASK = 'Use marketing_analysis to compare outcomes and spending with targets. Separate SMTP submissions from business results and flag small samples. Pick one segment, one conversion objective and one hypothesis. Use approved proof, a relevant offer and a single call to action. Draft a subject and body. Test the copy with preview_marketing_message for up to three matching records. Resolve missing variables. Use propose_campaign with a primary metric, proposed target and a stop or scale rule. Do not assume available spend.';
}
