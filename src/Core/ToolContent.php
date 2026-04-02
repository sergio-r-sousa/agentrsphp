<?php declare(strict_types=1);

namespace AgentRs\Core;

final class ToolContent
{
    private function __construct(
        public readonly string $type,
        public readonly ?string $text = null,
        public readonly ?string $data = null,
        public readonly ?string $mimeType = null,
        public readonly ?string $uri = null,
    ) {
    }

    public static function text(string $text): self
    {
        return new self(type: 'text', text: $text);
    }

    public static function image(string $data, string $mimeType): self
    {
        return new self(type: 'image', data: $data, mimeType: $mimeType);
    }

    public static function resource(string $uri, ?string $text = null): self
    {
        return new self(type: 'resource', uri: $uri, text: $text);
    }
}
