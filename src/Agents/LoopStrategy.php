<?php declare(strict_types=1);

namespace AgentRs\Agents;

final class LoopStrategy
{
    public const REACT = 'react';
    public const COT = 'cot';
    public const PLAN_AND_EXECUTE = 'plan_and_execute';
    public const CUSTOM = 'custom';

    public function __construct(
        public readonly string $type,
        public readonly ?int $maxSteps = null,
        public readonly ?string $instruction = null,
    ) {
    }

    public static function react(int $maxSteps = 8): self
    {
        return new self(self::REACT, $maxSteps);
    }

    public static function cot(): self
    {
        return new self(self::COT);
    }

    public static function planAndExecute(int $maxSteps = 8): self
    {
        return new self(self::PLAN_AND_EXECUTE, $maxSteps);
    }

    public static function custom(string $instruction): self
    {
        return new self(self::CUSTOM, null, $instruction);
    }

    public function maxStepsHint(int $fallback): int
    {
        return match ($this->type) {
            self::REACT, self::PLAN_AND_EXECUTE => $this->maxSteps ?? $fallback,
            default => $fallback,
        };
    }
}
