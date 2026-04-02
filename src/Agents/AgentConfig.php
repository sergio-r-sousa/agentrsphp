<?php declare(strict_types=1);

namespace AgentRs\Agents;

final class AgentConfig
{
    public function __construct(
        public string $model = '',
        public ?float $temperature = 0.2,
        public ?int $maxTokens = 4096,
        public LoopStrategy $loopStrategy = new LoopStrategy(LoopStrategy::REACT, 8),
        public int $maxSteps = 8,
    ) {
    }
}
