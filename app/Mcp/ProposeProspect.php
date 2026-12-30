<?php

namespace App\Mcp;

use Laravel\Mcp\Server\Attributes\Description;

#[Description('Propose a prospect, qualification assessment or next step. New records require company. Pair next_action with follow_up. Email changes clear consent. Never infer opt-in.')]
class ProposeProspect extends ProposeRecord
{
    protected const KIND = 'prospects';

    protected string $name = 'propose_prospect';
}
