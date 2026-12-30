<?php

namespace App\Mcp;

use Laravel\Mcp\Server\Attributes\Description;

#[Description('Propose a business insight for review. New records require title, finding and relevance. Include dated evidence, confidence, source links and a testable recommendation.')]
class ProposeInsight extends ProposeRecord
{
    protected const KIND = 'insights';

    protected string $name = 'propose_insight';
}
