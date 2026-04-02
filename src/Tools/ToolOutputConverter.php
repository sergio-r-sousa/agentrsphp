<?php declare(strict_types=1);

namespace AgentRs\Tools;

use AgentRs\Core\ToolOutput;

final class ToolOutputConverter
{
    private function __construct()
    {
    }

    public static function convert(mixed $value): ToolOutput
    {
        if ($value instanceof ToolOutput) {
            return $value;
        }

        if (is_string($value)) {
            return ToolOutput::text($value);
        }

        if (is_array($value)) {
            return ToolOutput::text(json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        }

        return ToolOutput::text((string) $value);
    }
}
