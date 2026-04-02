<?php declare(strict_types=1);

namespace AgentRs\Core;

final class AgentOutput
{
    /**
     * @param list<Message> $messages
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $text = '',
        public readonly int $steps = 0,
        public readonly Usage $usage = new Usage(),
        public readonly array $messages = [],
        public readonly array $metadata = [],
    ) {
    }
}
