<?php declare(strict_types=1);

namespace AgentRs\Memory;

use AgentRs\Core\Message;
use AgentRs\Core\Role;

final class SlidingWindowMemory implements SearchableMemoryInterface
{
    private ?Message $systemMessage = null;

    /**
     * @var list<Message>
     */
    private array $messages = [];

    public function __construct(
        private readonly int $windowSize,
    ) {
    }

    public static function new(int $windowSize): self
    {
        return new self($windowSize);
    }

    public function store(string $key, Message $value): void
    {
        if ($value->role === Role::System) {
            $this->systemMessage = $value;

            return;
        }

        $this->messages[] = $value;
        while (count($this->messages) > $this->windowSize) {
            array_shift($this->messages);
        }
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
        $history = $this->messages;
        if ($this->systemMessage !== null) {
            array_unshift($history, $this->systemMessage);
        }

        return $history;
    }

    public function clear(): void
    {
        $this->messages = [];
    }

    public function tokenCount(): int
    {
        $total = 0;
        foreach ($this->messages as $message) {
            $total += intdiv(mb_strlen($message->textContent()), 4);
        }

        return $total;
    }

    public function search(string $query, int $limit): array
    {
        return $this->retrieve($query, $limit);
    }
}
