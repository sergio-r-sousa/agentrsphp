<?php declare(strict_types=1);

namespace AgentRs\Core\Serialization;

use AgentRs\Core\ContentPart;
use AgentRs\Core\Message;
use AgentRs\Core\MessageContent;
use AgentRs\Core\Role;
use AgentRs\Core\ToolCall;

final class MessageMapper
{
    private function __construct()
    {
    }

    /**
     * @return array<string, mixed>
     */
    public static function toArray(Message $message): array
    {
        return array_filter([
            'role' => $message->role->value,
            'content' => self::messageContentToArray($message->content),
            'tool_calls' => $message->toolCalls === null ? null : array_map(
                static fn (ToolCall $toolCall): array => [
                    'id' => $toolCall->id,
                    'name' => $toolCall->name,
                    'arguments' => $toolCall->arguments,
                ],
                $message->toolCalls,
            ),
            'tool_call_id' => $message->toolCallId,
            'metadata' => $message->metadata,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): Message
    {
        $toolCalls = null;
        if (isset($payload['tool_calls']) && is_array($payload['tool_calls'])) {
            $toolCalls = [];
            foreach ($payload['tool_calls'] as $toolCall) {
                if (!is_array($toolCall)) {
                    continue;
                }

                $toolCalls[] = new ToolCall(
                    id: isset($toolCall['id']) ? (string) $toolCall['id'] : '',
                    name: isset($toolCall['name']) ? (string) $toolCall['name'] : '',
                    arguments: is_array($toolCall['arguments'] ?? null) ? $toolCall['arguments'] : [],
                );
            }
        }

        return new Message(
            role: Role::from((string) $payload['role']),
            content: self::messageContentFromArray($payload['content'] ?? ''),
            toolCalls: $toolCalls,
            toolCallId: isset($payload['tool_call_id']) ? (string) $payload['tool_call_id'] : null,
            metadata: is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [],
        );
    }

    /**
     * @return string|list<array<string, mixed>>
     */
    private static function messageContentToArray(MessageContent $content): string|array
    {
        if ($content->text !== null) {
            return $content->text;
        }

        return array_map(
            static fn (ContentPart $part): array => $part->toArray(),
            $content->parts,
        );
    }

    /**
     * @param mixed $payload
     */
    private static function messageContentFromArray(mixed $payload): MessageContent
    {
        if (is_string($payload)) {
            return MessageContent::text($payload);
        }

        if (!is_array($payload)) {
            return MessageContent::text('');
        }

        $parts = [];

        foreach ($payload as $part) {
            if (!is_array($part) || !is_string($part['type'] ?? null)) {
                continue;
            }

            $parts[] = match ($part['type']) {
                'text' => ContentPart::text((string) ($part['text'] ?? '')),
                'image' => ContentPart::image((string) ($part['data'] ?? ''), isset($part['mime_type']) ? (string) $part['mime_type'] : null),
                'json' => ContentPart::json(is_array($part['value'] ?? null) ? $part['value'] : []),
                'resource' => ContentPart::resource((string) ($part['uri'] ?? ''), isset($part['text']) ? (string) $part['text'] : null),
                default => null,
            };
        }

        return MessageContent::parts(array_values(array_filter($parts)));
    }
}
