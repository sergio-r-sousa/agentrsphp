<?php declare(strict_types=1);

namespace AgentRs\Config;

use AgentRs\Core\AgentInterface;
use AgentRs\Core\AgentOutput;
use AgentRs\Multi\MultiAgentOrchestrator;

final class ConfiguredRuntime
{
    private function __construct(
        private readonly AgentInterface|MultiAgentOrchestrator $runtime,
    ) {
    }

    public static function agent(AgentInterface $agent): self
    {
        return new self($agent);
    }

    public static function multi(MultiAgentOrchestrator $orchestrator): self
    {
        return new self($orchestrator);
    }

    public function run(string $input): AgentOutput
    {
        return $this->runtime->run($input);
    }
}
