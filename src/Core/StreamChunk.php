<?php declare(strict_types=1);

namespace AgentRs\Core;

final class StreamChunk
{
    /**
     * @param list<ToolCallDelta>|null $toolCallDelta
     */
    public function __construct(
        public readonly string $delta = '',
        public readonly ?array $toolCallDelta = null,
        public readonly ?StopReason $finishReason = null,
    ) {
    }
}
