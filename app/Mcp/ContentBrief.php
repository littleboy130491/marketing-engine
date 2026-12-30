<?php

namespace App\Mcp;

class ContentBrief extends StrategyPrompt
{
    protected string $name = 'content_ideation';

    protected string $description = 'Turn approved insights into audience-specific content ideas.';

    protected const TASK = 'Read marketing_docs. Use marketing_records to inspect relevant saved insights, their sources and existing content_ideas. Build on current insights only. Verify one that is due for a check before using it, and name the period when citing Periodical data. Propose distinct angles with propose_content_idea. Include the saved insight_id, intended reader, desired action, channel, format, outline, evidence links and a measurable objective. Never claim to have published or created external documents.';
}
