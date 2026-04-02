<?php declare(strict_types=1);

namespace AgentRs\Support;

use JsonException;

final class HttpResponse
{
    /**
     * @param array<string, list<string>> $headers
     */
    public function __construct(
        public readonly int $statusCode,
        public readonly array $headers,
        public readonly string $body,
    ) {
    }

    public function header(string $name): ?string
    {
        $values = $this->headers[strtolower($name)] ?? null;

        if ($values === null || $values === []) {
            return null;
        }

        return $values[0];
    }

    /**
     * @return array<string, mixed>
     */
    public function json(): array
    {
        try {
            /** @var array<string, mixed> $decoded */
            $decoded = json_decode($this->body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new \RuntimeException($exception->getMessage(), 0, $exception);
        }

        return $decoded;
    }
}
