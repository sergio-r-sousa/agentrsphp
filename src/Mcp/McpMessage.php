<?php declare(strict_types=1);

namespace AgentRs\Mcp;

final class McpMessage
{
    /**
     * @param array<string, mixed>|null $params
     * @param array<string, mixed>|null $result
     * @param array<string, mixed>|null $error
     */
    public function __construct(
        public readonly string $jsonrpc = '2.0',
        public readonly int|string|null $id = null,
        public readonly ?string $method = null,
        public readonly ?array $params = null,
        public readonly ?array $result = null,
        public readonly ?array $error = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'jsonrpc' => $this->jsonrpc,
            'id' => $this->id,
            'method' => $this->method,
            'params' => $this->params,
            'result' => $this->result,
            'error' => $this->error,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
