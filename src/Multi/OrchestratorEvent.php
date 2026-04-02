<?php declare(strict_types=1);

namespace AgentRs\Multi;

use AgentRs\Core\AgentOutput;

final class OrchestratorEvent
{
    private function __construct(
        public readonly string $type,
        public readonly string $agent,
        public readonly AgentOutput $output,
    ) {
    }

    public static function agentCompleted(string $agent, AgentOutput $output): self
    {
        return new self('agent_completed', $agent, $output);
    }
}
