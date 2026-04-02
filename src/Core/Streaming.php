<?php declare(strict_types=1);

namespace AgentRs\Core;

use AgentRs\Core\Error\InvalidStreamException;
use JsonException;

final class Streaming
{
    private function __construct()
    {
    }

    public static function parseSseChunk(string $bytes): ?StreamChunk
    {
        if (!mb_check_encoding($bytes, 'UTF-8')) {
            throw new InvalidStreamException('Invalid stream payload');
        }

        foreach (preg_split("/(\r\n|\n|\r)/", $bytes) ?: [] as $line) {
            if (!str_starts_with($line, 'data:')) {
                continue;
            }

            $payload = trim(substr($line, 5));
            if ($payload === '') {
                continue;
            }

            if ($payload === '[DONE]') {
                return null;
            }

            try {
                /** @var array<string, mixed> $value */
                $value = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new InvalidStreamException($exception->getMessage(), 0, $exception);
            }

            return self::mapOpenAiLikeChunk($value);
        }

        return null;
    }

    public static function mapStopReason(string $value): StopReason
    {
        return match ($value) {
            'stop', 'end_turn' => StopReason::stop(),
            'tool_use', 'tool_calls' => StopReason::toolUse(),
            'length', 'max_tokens' => StopReason::maxTokens(),
            default => StopReason::other($value),
        };
    }

    /**
     * @param array<string, mixed> $value
     */
    private static function mapOpenAiLikeChunk(array $value): StreamChunk
    {
        $choice = [];

        if (isset($value['choices']) && is_array($value['choices']) && isset($value['choices'][0]) && is_array($value['choices'][0])) {
            $choice = $value['choices'][0];
        }

        $deltaValue = isset($choice['delta']) && is_array($choice['delta']) ? $choice['delta'] : [];
        $delta = isset($deltaValue['content']) && is_string($deltaValue['content']) ? $deltaValue['content'] : '';
        $toolCallDelta = null;

        if (isset($deltaValue['tool_calls']) && is_array($deltaValue['tool_calls'])) {
            $items = [];
            foreach ($deltaValue['tool_calls'] as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $function = isset($item['function']) && is_array($item['function']) ? $item['function'] : [];
                $items[] = new ToolCallDelta(
                    index: isset($item['index']) ? (int) $item['index'] : 0,
                    id: isset($item['id']) && is_string($item['id']) ? $item['id'] : null,
                    name: isset($function['name']) && is_string($function['name']) ? $function['name'] : null,
                    argumentsDelta: isset($function['arguments']) && is_string($function['arguments']) ? $function['arguments'] : null,
                );
            }

            if ($items !== []) {
                $toolCallDelta = $items;
            }
        }

        $finishReason = isset($choice['finish_reason']) && is_string($choice['finish_reason'])
            ? self::mapStopReason($choice['finish_reason'])
            : null;

        return new StreamChunk($delta, $toolCallDelta, $finishReason);
    }
}
