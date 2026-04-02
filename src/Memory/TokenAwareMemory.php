<?php declare(strict_types=1);

namespace AgentRs\Memory;

use AgentRs\Core\Message;
use AgentRs\Core\Role;

final class TokenAwareMemory implements SearchableMemoryInterface
{
    /**
     * @var list<Message>
     */
    private array $messages = [];

    public function __construct(
        private readonly int $maxTokens,
        private readonly TokenizerInterface $tokenizer = new ApproximateTokenizer(),
    ) {
    }

    public static function new(int $maxTokens): self
    {
        return new self($maxTokens);
    }

    public static function withTokenizer(int $maxTokens, TokenizerInterface $tokenizer): self
    {
        return new self($maxTokens, $tokenizer);
    }

    public function store(string $key, Message $value): void
    {
        $this->messages[] = $value;
        $this->trimToBudget();
    }

    public function retrieve(string $query, int $limit): array
    {
        $query = mb_strtolower($query);
        $results = [];

        foreach ($this->messages as $message) {
            if (str_contains(mb_strtolower($message->textContent()), $query)) {
                $results[] = $message;
            }

            if (count($results) >= $limit) {
                break;
            }
        }

        return $results;
    }

    public function history(): array
    {
        return $this->messages;
    }

    public function clear(): void
    {
        $this->messages = [];
    }

    public function tokenCount(): int
    {
        return $this->totalTokens();
    }

    public function search(string $query, int $limit): array
    {
        return $this->retrieve($query, $limit);
    }

    private function totalTokens(): int
    {
        $total = 0;
        foreach ($this->messages as $message) {
            $total += $this->tokenizer->count($message->textContent());
        }

        return $total;
    }

    private function trimToBudget(): void
    {
        while ($this->totalTokens() > $this->maxTokens && count($this->messages) > 1) {
            $index = null;

            foreach ($this->messages as $offset => $message) {
                if ($message->role !== Role::System) {
                    $index = $offset;
                    break;
                }
            }

            if ($index === null) {
                break;
            }

            array_splice($this->messages, $index, 1);
        }
    }
}
