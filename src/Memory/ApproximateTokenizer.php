<?php declare(strict_types=1);

namespace AgentRs\Memory;

final class ApproximateTokenizer implements TokenizerInterface
{
    public function count(string $text): int
    {
        return (int) ceil(mb_strlen($text) / 3.5);
    }
}
