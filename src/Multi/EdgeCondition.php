<?php declare(strict_types=1);

namespace AgentRs\Multi;

final class EdgeCondition
{
    public const ALWAYS = 'always';
    public const CONTAINS = 'contains';
    public const END = 'end';

    private function __construct(
        public readonly string $type,
        public readonly ?string $value = null,
    ) {
    }

    public static function always(): self
    {
        return new self(self::ALWAYS);
    }

    public static function contains(string $keyword): self
    {
        return new self(self::CONTAINS, $keyword);
    }

    public static function end(): self
    {
        return new self(self::END);
    }
}
