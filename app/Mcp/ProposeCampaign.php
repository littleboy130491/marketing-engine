<?php

namespace App\Mcp;

use Laravel\Mcp\Server\Attributes\Description;

#[Description('Propose or revise an unsent email or ad. New drafts require title, channel, subject and body. Use marketing_context for placeholders. Approval saves a draft only.')]
class ProposeCampaign extends ProposeRecord
{
    protected const KIND = 'campaigns';

    protected string $name = 'propose_campaign';
}
