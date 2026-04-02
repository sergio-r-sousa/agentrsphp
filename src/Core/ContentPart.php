<?php declare(strict_types=1);

namespace AgentRs\Core;

final class ContentPart
{
    /**
     * @param array<string, mixed>|null $value
     */
    private function __construct(
        public readonly string $type,
        public readonly ?string $text = null,
        public readonly ?string $data = null,
        public readonly ?string $mimeType = null,
        public readonly ?array $value = null,
        public readonly ?string $uri = null,
    ) {
    }

    public static function text(string $text): self
    {
        return new self(type: 'text', text: $text);
    }

    /**
     * @param array<string, mixed> $value
     */
    public static function json(array $value): self
    {
        return new self(type: 'json', value: $value);
    }

    public static function image(string $data, ?string $mimeType = null): self
    {
        return new self(type: 'image', data: $data, mimeType: $mimeType);
    }

    public static function resource(string $uri, ?string $text = null): self
    {
        return new self(type: 'resource', uri: $uri, text: $text);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'type' => $this->type,
            'text' => $this->text,
            'data' => $this->data,
            'mime_type' => $this->mimeType,
            'value' => $this->value,
            'uri' => $this->uri,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
