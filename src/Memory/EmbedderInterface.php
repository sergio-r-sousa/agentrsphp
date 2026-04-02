<?php declare(strict_types=1);

namespace AgentRs\Memory;

interface EmbedderInterface
{
    /**
     * @return list<float>
     */
    public function embed(string $text): array;
}
