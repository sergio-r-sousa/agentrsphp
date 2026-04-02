<?php declare(strict_types=1);

namespace AgentRs\Memory;

use AgentRs\Core\Message;
use AgentRs\Support\Uuid;

final class VectorMemory implements SearchableMemoryInterface
{
    private readonly InMemoryMemory $recent;

    public function __construct(
        private readonly EmbedderInterface $embedder = new SimpleEmbedder(),
        private readonly VectorStoreInterface $store = new InMemoryVectorStore(),
    ) {
        $this->recent = InMemoryMemory::new();
    }

    public static function new(): self
    {
        return new self();
    }

    public static function withComponents(EmbedderInterface $embedder, VectorStoreInterface $store): self
    {
        return new self($embedder, $store);
    }

    public function store(string $key, Message $value): void
    {
        $this->store->upsert(
            $key . '-' . Uuid::v4(),
            $this->embedder->embed($value->textContent()),
            $value,
        );
        $this->recent->store($key, $value);
    }

    public function retrieve(string $query, int $limit): array
    {
        return array_map(
            static fn (VectorSearchResult $result): Message => $result->payload,
            $this->store->search($this->embedder->embed($query), $limit),
        );
    }

    public function history(): array
    {
        return $this->recent->history();
    }

    public function clear(): void
    {
        $this->store->clear();
        $this->recent->clear();
    }

    public function tokenCount(): int
    {
        return $this->recent->tokenCount();
    }

    public function search(string $query, int $limit): array
    {
        return $this->retrieve($query, $limit);
    }
}
