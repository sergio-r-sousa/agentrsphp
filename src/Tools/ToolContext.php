<?php declare(strict_types=1);

namespace AgentRs\Tools;

use AgentRs\Support\HttpClient;

final class ToolContext
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly HttpClient $http = new HttpClient(),
        public readonly array $metadata = [],
    ) {
    }
}
