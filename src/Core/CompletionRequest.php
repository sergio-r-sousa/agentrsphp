<?php declare(strict_types=1);

namespace AgentRs\Core;

final class CompletionRequest
{
    /**
     * @param list<Message> $messages
     * @param list<ToolDefinition>|null $tools
     * @param array<string, mixed> $extra
     */
    public function __construct(
        public readonly array $messages,
        public readonly ?array $tools,
        public readonly string $model,
        public readonly ?float $temperature,
        public readonly ?int $maxTokens,
        public readonly bool $stream,
        public readonly ?string $system,
        public readonly array $extra = [],
    ) {
    }
}
