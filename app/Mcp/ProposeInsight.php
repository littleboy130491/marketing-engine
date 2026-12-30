<?php

namespace App\Mcp;

use Laravel\Mcp\Server\Attributes\Description;

#[Description('Propose a business insight for review. New records require title, finding, relevance and lifespan, plus the period for Periodical or the condition for Situational. When newer data replaces a saved insight, propose a new one with supersedes_id instead of rewriting the old one. When an insight was checked and still holds, update its review_at and evidence. Include dated evidence, confidence, source links and a testable recommendation.')]
class ProposeInsight extends ProposeRecord
{
    protected const KIND = 'insights';

    protected string $name = 'propose_insight';
}
