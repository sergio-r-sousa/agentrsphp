<?php declare(strict_types=1);

namespace AgentRs\Memory;

use AgentRs\Core\Message;

final class VectorSearchResult
{
    public function __construct(
        public readonly float $score,
        public readonly Message $payload,
    ) {
    }
}
