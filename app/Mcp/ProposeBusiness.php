<?php

namespace App\Mcp;

use Laravel\Mcp\Server\Attributes\Description;

#[Description('Propose a business strategy or positioning change. New profiles require name, offer and audience.')]
class ProposeBusiness extends ProposeRecord
{
    protected const KIND = 'business';

    protected string $name = 'propose_business';
}
