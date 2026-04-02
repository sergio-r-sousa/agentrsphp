<?php declare(strict_types=1);

namespace AgentRs\Memory;

use AgentRs\Core\Message;

interface VectorStoreInterface
{
    /**
     * @param list<float> $vector
     */
    public function upsert(string $id, array $vector, Message $payload): void;

    /**
     * @param list<float> $query
     * @return list<VectorSearchResult>
     */
    public function search(array $query, int $limit): array;

    public function clear(): void;
}
