<?php declare(strict_types=1);

namespace AgentRs\Core;

final class AgentEvent
{
    /**
     * @param array<string, mixed>|null $input
     */
    private function __construct(
        public readonly string $type,
        public readonly ?string $text = null,
        public readonly ?string $name = null,
        public readonly ?array $input = null,
        public readonly ?AgentOutput $output = null,
    ) {
    }

    public static function thinking(string $text): self
    {
        return new self(type: 'thinking', text: $text);
    }

    /**
     * @param array<string, mixed> $input
     */
    public static function toolCall(string $name, array $input): self
    {
        return new self(type: 'tool_call', name: $name, input: $input);
    }

    public static function toolResult(string $name, string $output): self
    {
        return new self(type: 'tool_result', name: $name, text: $output);
    }

    public static function token(string $token): self
    {
        return new self(type: 'token', text: $token);
    }

    public static function done(AgentOutput $output): self
    {
        return new self(type: 'done', output: $output);
    }
}
