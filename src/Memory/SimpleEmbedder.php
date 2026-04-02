<?php declare(strict_types=1);

namespace AgentRs\Memory;

final class SimpleEmbedder implements EmbedderInterface
{
    public function embed(string $text): array
    {
        $buckets = array_fill(0, 16, 0.0);
        $bytes = unpack('C*', $text) ?: [];
        $index = 0;

        foreach ($bytes as $byte) {
            $buckets[$index % 16] += $byte / 255.0;
            $index++;
        }

        return $buckets;
    }
}
