<?php declare(strict_types=1);

namespace AgentRs\Core;

final class MessageContent
{
    /**
     * @param list<ContentPart> $parts
     */
    private function __construct(
        public readonly ?string $text = null,
        public readonly array $parts = [],
    ) {
    }

    public static function text(string $text): self
    {
        return new self(text: $text);
    }

    /**
     * @param list<ContentPart> $parts
     */
    public static function parts(array $parts): self
    {
        return new self(parts: $parts);
    }

    public function asText(): string
    {
        if ($this->text !== null) {
            return $this->text;
        }

        $chunks = [];

        foreach ($this->parts as $part) {
            if ($part->type === 'text' && $part->text !== null) {
                $chunks[] = $part->text;
                continue;
            }

            if ($part->type === 'json' && $part->value !== null) {
                $encoded = json_encode($part->value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                $chunks[] = $encoded === false ? '' : $encoded;
                continue;
            }

            if ($part->type === 'resource' && $part->text !== null) {
                $chunks[] = $part->text;
            }
        }

        return implode("\n", array_values(array_filter($chunks, static fn (string $value): bool => $value !== '')));
    }
}
