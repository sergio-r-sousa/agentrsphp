<?php declare(strict_types=1);

namespace AgentRs\Core;

use AgentRs\Support\Uuid;

final class CompletionResponse
{
    /**
     * @param array<string, mixed>|null $raw
     */
    public function __construct(
        public readonly Message $message,
        public readonly StopReason $stopReason,
        public readonly Usage $usage,
        public readonly string $model = '',
        public readonly ?array $raw = null,
    ) {
    }

    public static function text(string $text): self
    {
        return new self(
            message: Message::assistant($text),
            stopReason: StopReason::stop(),
            usage: new Usage(),
        );
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public static function toolCall(string $name, array $arguments): self
    {
        $message = new Message(
            role: Role::Assistant,
            content: MessageContent::text(''),
            toolCalls: [new ToolCall(Uuid::v4(), $name, $arguments)],
        );

        return new self(
            message: $message,
            stopReason: StopReason::toolUse(),
            usage: new Usage(),
        );
    }
}
