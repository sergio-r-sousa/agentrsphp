<?php declare(strict_types=1);

namespace AgentRs\Tools;

use AgentRs\Core\ToolInterface;
use AgentRs\Core\ToolOutput;
use ReflectionFunction;
use ReflectionMethod;

final class CallableTool implements ToolInterface
{
    /**
     * @param array<string, mixed> $schema
     * @param callable $handler
     */
    public function __construct(
        private readonly string $toolName,
        private readonly string $toolDescription,
        private readonly array $schema,
        private readonly mixed $handler,
    ) {
    }

    public function name(): string
    {
        return $this->toolName;
    }

    public function description(): string
    {
        return $this->toolDescription;
    }

    public function schema(): array
    {
        return $this->schema;
    }

    public function call(mixed $input): ToolOutput
    {
        $reflection = is_array($this->handler)
            ? new ReflectionMethod($this->handler[0], $this->handler[1])
            : new ReflectionFunction($this->handler);

        $result = $reflection->getNumberOfParameters() >= 2
            ? ($this->handler)($input, new ToolContext())
            : ($this->handler)($input);

        return ToolOutputConverter::convert($result);
    }
}
