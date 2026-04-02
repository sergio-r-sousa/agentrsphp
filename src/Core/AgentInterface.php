<?php declare(strict_types=1);

namespace AgentRs\Core;

interface AgentInterface
{
    public function run(string $input): AgentOutput;

    /**
     * // NOTE: comportamento adaptado - em Rust: BoxStream<Result<AgentEvent>>
     *
     * @return iterable<AgentEvent>
     */
    public function streamRun(string $input): iterable;
}
