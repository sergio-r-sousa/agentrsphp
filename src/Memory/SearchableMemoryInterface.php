<?php declare(strict_types=1);

namespace AgentRs\Memory;

use AgentRs\Core\MemoryInterface;

interface SearchableMemoryInterface extends MemoryInterface
{
    public function tokenCount(): int;

    /**
     * @return list<\AgentRs\Core\Message>
     */
    public function search(string $query, int $limit): array;
}
