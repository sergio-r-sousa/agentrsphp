<?php declare(strict_types=1);

namespace AgentRs\Core;

final class ToolDefinition
{
    /**
     * @param array<string, mixed> $schema
     */
    public function __construct(
        public readonly string $name,
        public readonly string $description,
        public readonly array $schema,
    ) {
    }
}
