<?php declare(strict_types=1);

namespace AgentRs\Tools;

use AgentRs\Core\Error\ToolException;

final class FilePathResolver
{
    /**
     * @param list<string> $allowedRoots
     */
    public static function resolve(array $allowedRoots, string $path): string
    {
        $absolute = self::isAbsolute($path)
            ? $path
            : getcwd() . DIRECTORY_SEPARATOR . $path;

        $canonical = realpath($absolute);
        if ($canonical === false) {
            $parent = dirname($absolute);
            $canonicalParent = realpath($parent);
            if ($canonicalParent === false) {
                throw new ToolException('Permission denied: ' . $absolute);
            }

            $canonical = $canonicalParent . DIRECTORY_SEPARATOR . basename($absolute);
        }

        if ($allowedRoots === []) {
            return $canonical;
        }

        foreach ($allowedRoots as $root) {
            $canonicalRoot = realpath($root);
            if ($canonicalRoot !== false && str_starts_with($canonical, $canonicalRoot)) {
                return $canonical;
            }
        }

        throw new ToolException('Permission denied: ' . $canonical);
    }

    private static function isAbsolute(string $path): bool
    {
        return str_starts_with($path, '/') || preg_match('/^[A-Za-z]:\\/', $path) === 1;
    }
}
