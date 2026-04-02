<?php declare(strict_types=1);

namespace AgentRs\Mcp;

final class McpTool
{
    /**
     * @param array<string, mixed> $inputSchema
     */
    public function __construct(
        public readonly string $name,
        public readonly string $description = '',
        public readonly array $inputSchema = [],
    ) {
    }
}
