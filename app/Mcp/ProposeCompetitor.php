<?php

namespace App\Mcp;

use Laravel\Mcp\Server\Attributes\Description;

#[Description('Propose competitor research and a strategic response. New records require company. Cite evidence.')]
class ProposeCompetitor extends ProposeRecord
{
    protected const KIND = 'competitors';

    protected string $name = 'propose_competitor';
}
