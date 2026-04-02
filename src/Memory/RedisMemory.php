<?php declare(strict_types=1);

namespace AgentRs\Memory;

use AgentRs\Core\Message;
use AgentRs\Core\Serialization\MessageMapper;
use AgentRs\Core\Error\MemoryException;
use Predis\Client;

final class RedisMemory implements SearchableMemoryInterface
{
    private readonly Client $client;
    private readonly int $ttlSeconds;

    public function __construct(string $redisUrl, private readonly string $sessionId, int $ttlSeconds = 3600)
    {
        $this->ttlSeconds = $ttlSeconds;

        try {
            $this->client = new Client($redisUrl);
        } catch (\Throwable $exception) {
            throw new MemoryException('Memory backend failed: ' . $exception->getMessage(), 0, $exception);
        }
    }

    public static function new(string $redisUrl, string $sessionId): self
    {
        return new self($redisUrl, $sessionId);
    }

    public function store(string $key, Message $value): void
    {
        try {
            $payload = json_encode(MessageMapper::toArray($value), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $this->client->rpush($this->key(), [$payload]);
            $this->client->expire($this->key(), $this->ttlSeconds);
        } catch (\Throwable $exception) {
            throw new MemoryException('Memory backend failed: ' . $exception->getMessage(), 0, $exception);
        }
    }

    public function retrieve(string $query, int $limit): array
    {
        $query = mb_strtolower($query);
        $results = [];

        foreach ($this->history() as $message) {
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
        try {
            $payloads = $this->client->lrange($this->key(), 0, -1);
        } catch (\Throwable $exception) {
            throw new MemoryException('Memory backend failed: ' . $exception->getMessage(), 0, $exception);
        }

        $messages = [];
        foreach ($payloads as $payload) {
            $decoded = json_decode((string) $payload, true, 512, JSON_THROW_ON_ERROR);
            if (is_array($decoded)) {
                $messages[] = MessageMapper::fromArray($decoded);
            }
        }

        return $messages;
    }

    public function clear(): void
    {
        try {
            $this->client->del([$this->key()]);
        } catch (\Throwable $exception) {
            throw new MemoryException('Memory backend failed: ' . $exception->getMessage(), 0, $exception);
        }
    }

    public function tokenCount(): int
    {
        $total = 0;
        foreach ($this->history() as $message) {
            $total += intdiv(mb_strlen($message->textContent()), 4);
        }

        return $total;
    }

    public function search(string $query, int $limit): array
    {
        return $this->retrieve($query, $limit);
    }

    private function key(): string
    {
        return 'agentrs:session:' . $this->sessionId;
    }
}
