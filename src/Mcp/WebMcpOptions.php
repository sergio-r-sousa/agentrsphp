<?php declare(strict_types=1);

namespace AgentRs\Mcp;

final class WebMcpOptions
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly ?string $apiKey = null,
        public readonly string $apiKeyHeader = 'Authorization',
        public readonly string $apiKeyPrefix = 'Bearer ',
        public readonly array $headers = [],
    ) {
    }

    public static function new(): self
    {
        return new self();
    }

    public function apiKey(string $apiKey): self
    {
        return new self($apiKey, $this->apiKeyHeader, $this->apiKeyPrefix, $this->headers);
    }

    public function apiKeyHeader(string $apiKeyHeader): self
    {
        return new self($this->apiKey, $apiKeyHeader, $this->apiKeyPrefix, $this->headers);
    }

    public function apiKeyPrefix(string $apiKeyPrefix): self
    {
        return new self($this->apiKey, $this->apiKeyHeader, $apiKeyPrefix, $this->headers);
    }

    public function bearerAuth(string $apiKey): self
    {
        return new self($apiKey, 'Authorization', 'Bearer ', $this->headers);
    }

    public function header(string $name, string $value): self
    {
        $headers = $this->headers;
        $headers[$name] = $value;

        return new self($this->apiKey, $this->apiKeyHeader, $this->apiKeyPrefix, $headers);
    }

    /**
     * @param array<string, string> $headers
     */
    public function headers(array $headers): self
    {
        return new self($this->apiKey, $this->apiKeyHeader, $this->apiKeyPrefix, $headers);
    }
}
