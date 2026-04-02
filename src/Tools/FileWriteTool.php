<?php declare(strict_types=1);

namespace AgentRs\Tools;

use AgentRs\Core\ToolInterface;
use AgentRs\Core\ToolOutput;
use AgentRs\Core\Error\ToolException;

final class FileWriteTool implements ToolInterface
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
        return 'file_write';
    }

    public function description(): string
    {
        return 'Write UTF-8 text files to allowed paths.';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'path' => ['type' => 'string'],
                'content' => ['type' => 'string'],
            ],
            'required' => ['path', 'content'],
        ];
    }

    public function call(mixed $input): ToolOutput
    {
        $path = is_array($input) && is_string($input['path'] ?? null) ? $input['path'] : null;
        $content = is_array($input) && is_string($input['content'] ?? null) ? $input['content'] : null;

        if ($path === null) {
            throw new ToolException("Invalid tool input: missing 'path'");
        }

        if ($content === null) {
            throw new ToolException("Invalid tool input: missing 'content'");
        }

        $resolved = FilePathResolver::resolve($this->root === null ? [] : [$this->root], $path);
        $parent = dirname($resolved);

        if (!is_dir($parent) && !mkdir($parent, 0777, true) && !is_dir($parent)) {
            throw new ToolException('Tool execution failed: unable to create parent directory');
        }

        if (@file_put_contents($resolved, $content) === false) {
            throw new ToolException('Tool execution failed: unable to write file');
        }

        return ToolOutput::text('ok');
    }
}
