<?php

namespace App\Mcp;

use Laravel\Mcp\Server\Attributes\Description;

#[Description('Propose an editorial brief for review. New records require title and angle. Link a saved insight via insight_id, include references and a working document if available. Never publishes or schedules.')]
class ProposeContentIdea extends ProposeRecord
{
    protected const KIND = 'content_ideas';

    protected string $name = 'propose_content_idea';
}
