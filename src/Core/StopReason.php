<?php declare(strict_types=1);

namespace AgentRs\Core;

final class StopReason
{
    public const STOP = 'stop';
    public const END_TURN = 'end_turn';
    public const TOOL_USE = 'tool_use';
    public const MAX_TOKENS = 'max_tokens';

    public function __construct(
        public readonly string $value,
    ) {
    }

    public static function stop(): self
    {
        return new self(self::STOP);
    }

    public static function endTurn(): self
    {
        return new self(self::END_TURN);
    }

    public static function toolUse(): self
    {
        return new self(self::TOOL_USE);
    }

    public static function maxTokens(): self
    {
        return new self(self::MAX_TOKENS);
    }

    public static function other(string $value): self
    {
        return new self($value);
    }

    public function is(string $value): bool
    {
        return $this->value === $value;
    }
}
