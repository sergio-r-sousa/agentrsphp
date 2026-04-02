<?php declare(strict_types=1);

namespace AgentRs\Llm;

use AgentRs\Core\LlmProviderInterface;

final class ProviderRegistry
{
    /**
     * @var array<string, LlmProviderInterface>
     */
    private array $providers = [];

    public static function new(): self
    {
        return new self();
    }

    public function register(LlmProviderInterface $provider): self
    {
        $this->providers[$provider->name()] = $provider;

        return $this;
    }

    public function get(string $name): ?LlmProviderInterface
    {
        return $this->providers[$name] ?? null;
    }
}
