<?php declare(strict_types=1);

namespace AgentRs\Tools;

use AgentRs\Core\ToolDefinition;
use AgentRs\Core\ToolInterface;
use AgentRs\Core\ToolOutput;
use AgentRs\Core\Error\ToolNotFoundException;
use AgentRs\Mcp\McpClient;
use AgentRs\Mcp\WebMcpOptions;

final class ToolRegistry
{
    /**
     * @var array<string, ToolInterface>
     */
    private array $tools = [];

    public static function new(): self
    {
        return new self();
    }

    public function register(ToolInterface $tool): self
    {
        $this->tools[$tool->name()] = $tool;

        return $this;
    }

    public function registerBoxed(ToolInterface $tool): self
    {
        return $this->register($tool);
    }

    public function get(string $name): ?ToolInterface
    {
        return $this->tools[$name] ?? null;
    }

    public function contains(string $name): bool
    {
        return isset($this->tools[$name]);
    }

    public function len(): int
    {
        return count($this->tools);
    }

    public function isEmpty(): bool
    {
        return $this->tools === [];
    }

    /**
     * @return list<ToolDefinition>
     */
    public function toDefinitions(): array
    {
        return array_values(array_map(
            static fn (ToolInterface $tool): ToolDefinition => new ToolDefinition(
                name: $tool->name(),
                description: $tool->description(),
                schema: $tool->schema(),
            ),
            $this->tools,
        ));
    }

    public function call(string $name, mixed $input): ToolOutput
    {
        $tool = $this->get($name);
        if ($tool === null) {
            throw new ToolNotFoundException(sprintf('Tool not found: %s', $name));
        }

        return $tool->call($input);
    }

    public function merge(self $other): self
    {
        foreach ($other->tools as $tool) {
            $this->register($tool);
        }

        return $this;
    }

    public function registerMcp(string $command): self
    {
        $tools = str_starts_with($command, 'http://') || str_starts_with($command, 'https://')
            ? McpClient::connectTools($command)
            : McpClient::spawnTools($command);

        foreach ($tools as $tool) {
            $this->register($tool);
        }

        return $this;
    }

    public function registerMcpHttp(string $endpoint): self
    {
        return $this->registerMcp($endpoint);
    }

    public function registerMcpHttpWithApiKey(string $endpoint, string $apiKey): self
    {
        return $this->registerMcpHttpWithOptions($endpoint, WebMcpOptions::new()->apiKey($apiKey));
    }

    public function registerMcpHttpWithOptions(string $endpoint, WebMcpOptions $options): self
    {
        foreach (McpClient::connectToolsWithOptions($endpoint, $options) as $tool) {
            $this->register($tool);
        }

        return $this;
    }
}
