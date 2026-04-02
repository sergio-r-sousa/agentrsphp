<?php declare(strict_types=1);

namespace AgentRs\Multi;

final class GraphEdge
{
    public function __construct(
        public readonly string $from,
        public readonly string $to,
        public readonly EdgeCondition $condition,
    ) {
    }
}
