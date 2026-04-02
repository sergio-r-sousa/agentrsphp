<?php declare(strict_types=1);

namespace AgentRs\Multi;

use AgentRs\Core\Message;

final class SharedConversation
{
    /**
     * @var list<Message>
     */
    private array $messages = [];

    public static function new(): self
    {
        return new self();
    }

    public function add(string $agentName, Message $message): void
    {
        $metadata = $message->metadata;
        $metadata['agent'] = $agentName;
        $this->messages[] = new Message(
            role: $message->role,
            content: $message->content,
            toolCalls: $message->toolCalls,
            toolCallId: $message->toolCallId,
            metadata: $metadata,
        );
    }

    public function getAll(): array
    {
        return $this->messages;
    }
}
