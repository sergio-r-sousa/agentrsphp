<?php declare(strict_types=1);

namespace AgentRs\Memory;

use AgentRs\Core\Message;

final class InMemoryVectorStore implements VectorStoreInterface
{
    /**
     * @var list<array{id:string, vector:list<float>, payload:Message}>
     */
    private array $items = [];

    public function upsert(string $id, array $vector, Message $payload): void
    {
        foreach ($this->items as $index => $item) {
            if ($item['id'] === $id) {
                $this->items[$index] = ['id' => $id, 'vector' => $vector, 'payload' => $payload];

                return;
            }
        }

        $this->items[] = ['id' => $id, 'vector' => $vector, 'payload' => $payload];
    }

    public function search(array $query, int $limit): array
    {
        $results = array_map(
            fn (array $item): VectorSearchResult => new VectorSearchResult(
                score: self::cosineSimilarity($item['vector'], $query),
                payload: $item['payload'],
            ),
            $this->items,
        );

        usort($results, static fn (VectorSearchResult $left, VectorSearchResult $right): int => $right->score <=> $left->score);

        return array_slice($results, 0, $limit);
    }

    public function clear(): void
    {
        $this->items = [];
    }

    /**
     * @param list<float> $left
     * @param list<float> $right
     */
    private static function cosineSimilarity(array $left, array $right): float
    {
        if ($left === [] || count($left) !== count($right)) {
            return 0.0;
        }

        $dot = 0.0;
        $leftNorm = 0.0;
        $rightNorm = 0.0;

        foreach ($left as $index => $value) {
            $other = $right[$index] ?? 0.0;
            $dot += $value * $other;
            $leftNorm += $value * $value;
            $rightNorm += $other * $other;
        }

        if ($leftNorm === 0.0 || $rightNorm === 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($leftNorm) * sqrt($rightNorm));
    }
}
