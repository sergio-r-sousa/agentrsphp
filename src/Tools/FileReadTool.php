<?php declare(strict_types=1);

namespace AgentRs\Tools;

use AgentRs\Core\ToolInterface;
use AgentRs\Core\ToolOutput;
use AgentRs\Core\Error\ToolException;

final class FileReadTool implements ToolInterface
{
    /**
     * @param string|null $root
     */
    public function __construct(
        private readonly ?string $root = null,
    ) {
    }

    public function name(): string
    {
        return 'file_read';
    }

    public function description(): string
    {
        return 'Read UTF-8 text files from allowed paths.';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'path' => ['type' => 'string'],
            ],
            'required' => ['path'],
        ];
    }

    public function call(mixed $input): ToolOutput
    {
        $path = is_array($input) && is_string($input['path'] ?? null) ? $input['path'] : null;
        if ($path === null) {
            throw new ToolException("Invalid tool input: missing 'path'");
        }

        $resolved = FilePathResolver::resolve($this->root === null ? [] : [$this->root], $path);
        $content = @file_get_contents($resolved);
        if ($content === false) {
            throw new ToolException('Tool execution failed: unable to read file');
        }

        return ToolOutput::text($content);
    }
}
