<?php declare(strict_types=1);

namespace AgentRs\Core;

interface ToolInterface
{
    public function name(): string;

    public function description(): string;

    /**
     * @return array<string, mixed>
     */
    public function schema(): array;

    public function call(mixed $input): ToolOutput;
}
