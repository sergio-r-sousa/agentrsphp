<?php declare(strict_types=1);

namespace AgentRs\Core;

final class ToolOutput
{
    /**
     * @param list<ToolContent> $content
     */
    public function __construct(
        public readonly array $content,
        public readonly bool $isError = false,
    ) {
    }

    public static function text(string $text): self
    {
        return new self([ToolContent::text($text)]);
    }

    public static function error(string $text): self
    {
        return new self([ToolContent::text($text)], true);
    }

    public function textContent(): string
    {
        $chunks = [];

        foreach ($this->content as $item) {
            if ($item->type === 'text' && $item->text !== null) {
                $chunks[] = $item->text;
                continue;
            }

            if ($item->type === 'resource' && $item->text !== null) {
                $chunks[] = $item->text;
            }
        }

        return implode("\n", $chunks);
    }
}
