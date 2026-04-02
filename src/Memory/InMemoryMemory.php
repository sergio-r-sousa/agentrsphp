<?php declare(strict_types=1);

namespace AgentRs\Memory;

use AgentRs\Core\MemoryInterface;
use AgentRs\Core\Message;

final class InMemoryMemory implements MemoryInterface, SearchableMemoryInterface
{
    /**
     * @var list<Message>
     */
    private array $messages = [];

    public function __construct(
        private readonly ?int $maxMessages = null,
    ) {
    }

    public static function new(): self
    {
        return new self();
    }

    public static function withMaxMessages(int $maxMessages): self
    {
        return new self($maxMessages);
    }

    public function store(string $key, Message $value): void
    {
        $this->messages[] = $value;
        $this->trim();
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

    private function trim(): void
    {
        if ($this->maxMessages === null || count($this->messages) <= $this->maxMessages) {
            return;
        }

        $overflow = count($this->messages) - $this->maxMessages;
        $this->messages = array_slice($this->messages, $overflow);
    }
}
