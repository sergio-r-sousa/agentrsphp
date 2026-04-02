<?php declare(strict_types=1);

namespace AgentRs\Core;

final class Message
{
    /**
     * @param list<ToolCall>|null $toolCalls
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly Role $role,
        public readonly MessageContent $content,
        public readonly ?array $toolCalls = null,
        public readonly ?string $toolCallId = null,
        public readonly array $metadata = [],
    ) {
    }

    public static function system(string $content): self
    {
        return self::new(Role::System, MessageContent::text($content));
    }

    public static function user(string $content): self
    {
        return self::new(Role::User, MessageContent::text($content));
    }

    public static function assistant(string $content): self
    {
        return self::new(Role::Assistant, MessageContent::text($content));
    }

    public static function new(Role $role, MessageContent $content): self
    {
        return new self($role, $content);
    }

    public static function toolResult(string $toolCallId, string $toolName, ToolOutput $output): self
    {
        return new self(
            role: Role::Tool,
            content: MessageContent::text($output->textContent()),
            toolCallId: $toolCallId,
            metadata: ['tool_name' => $toolName],
        );
    }

    public function textContent(): string
    {
        return $this->content->asText();
    }
}
