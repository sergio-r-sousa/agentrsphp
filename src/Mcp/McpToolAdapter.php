<?php declare(strict_types=1);

namespace AgentRs\Mcp;

use AgentRs\Core\ToolInterface;
use AgentRs\Core\ToolOutput;

final class McpToolAdapter implements ToolInterface
{
    public function __construct(
        private readonly McpClient $client,
        private readonly McpTool $tool,
    ) {
    }

    public function name(): string
    {
        return $this->tool->name;
    }

    public function description(): string
    {
        return $this->tool->description;
    }

    public function schema(): array
    {
        return $this->tool->inputSchema;
    }

    public function call(mixed $input): ToolOutput
    {
        return $this->client->callTool($this->tool->name, is_array($input) ? $input : [])->intoToolOutput();
    }
}
