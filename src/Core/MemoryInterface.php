<?php declare(strict_types=1);

namespace AgentRs\Core;

interface MemoryInterface
{
    public function store(string $key, Message $value): void;

    /**
     * @return list<Message>
     */
    public function retrieve(string $query, int $limit): array;

    /**
     * @return list<Message>
     */
    public function history(): array;

    public function clear(): void;
}
