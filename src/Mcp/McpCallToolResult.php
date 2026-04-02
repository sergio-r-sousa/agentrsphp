<?php declare(strict_types=1);

namespace AgentRs\Mcp;

use AgentRs\Core\ToolOutput;

final class McpCallToolResult
{
    /**
     * @param list<array<string, mixed>> $content
     */
    public function __construct(
        public readonly array $content,
        public readonly bool $isError = false,
    ) {
    }

    public function intoToolOutput(): ToolOutput
    {
        $parts = [];
        foreach ($this->content as $item) {
            if (is_string($item['text'] ?? null)) {
                $parts[] = $item['text'];
            }
        }

        return $this->isError ? ToolOutput::error(implode("\n", $parts)) : ToolOutput::text(implode("\n", $parts));
    }
}
