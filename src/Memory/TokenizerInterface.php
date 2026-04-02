<?php declare(strict_types=1);

namespace AgentRs\Memory;

interface TokenizerInterface
{
    public function count(string $text): int;
}
