<?php declare(strict_types=1);

namespace AgentRs\Agents;

use AgentRs\Core\LlmProviderInterface;
use AgentRs\Core\MemoryInterface;
use AgentRs\Core\ToolInterface;
use AgentRs\Core\Error\NoLlmProviderException;
use AgentRs\Tools\ToolRegistry;

final class AgentBuilder
{
    public function __construct(
        private readonly ?LlmProviderInterface $llm,
        private readonly MemoryInterface $memory,
        private readonly ?ToolRegistry $tools,
        private readonly ?string $systemPrompt,
        private readonly AgentConfig $config,
    ) {
    }

    public function system(string $prompt): self
    {
        return new self($this->llm, $this->memory, $this->tools, $prompt, clone $this->config);
    }

    public function tools(ToolRegistry $tools): self
    {
        return new self($this->llm, $this->memory, $tools, $this->systemPrompt, clone $this->config);
    }

    public function tool(ToolInterface $tool): self
    {
        $registry = $this->tools ?? ToolRegistry::new();
        $registry->register($tool);

        return new self($this->llm, $this->memory, $registry, $this->systemPrompt, clone $this->config);
    }

    public function memory(MemoryInterface $memory): self
    {
        return new self($this->llm, $this->memoryClone($memory), $this->tools, $this->systemPrompt, clone $this->config);
    }

    public function model(string $model): self
    {
        $config = clone $this->config;
        $config->model = $model;

        return new self($this->llm, $this->memory, $this->tools, $this->systemPrompt, $config);
    }

    public function temperature(float $temperature): self
    {
        $config = clone $this->config;
        $config->temperature = $temperature;

        return new self($this->llm, $this->memory, $this->tools, $this->systemPrompt, $config);
    }

    public function maxTokens(int $maxTokens): self
    {
        $config = clone $this->config;
        $config->maxTokens = $maxTokens;

        return new self($this->llm, $this->memory, $this->tools, $this->systemPrompt, $config);
    }

    public function loopStrategy(LoopStrategy $loopStrategy): self
    {
        $config = clone $this->config;
        $config->maxSteps = $loopStrategy->maxStepsHint($config->maxSteps);
        $config->loopStrategy = $loopStrategy;

        return new self($this->llm, $this->memory, $this->tools, $this->systemPrompt, $config);
    }

    public function maxSteps(int $maxSteps): self
    {
        $config = clone $this->config;
        $config->maxSteps = $maxSteps;

        return new self($this->llm, $this->memory, $this->tools, $this->systemPrompt, $config);
    }

    public function llm(LlmProviderInterface $llm): self
    {
        return new self($llm, $this->memory, $this->tools, $this->systemPrompt, clone $this->config);
    }

    public function llmArc(LlmProviderInterface $llm): self
    {
        return $this->llm($llm);
    }

    public function build(): AgentRunner
    {
        if ($this->llm === null) {
            throw new NoLlmProviderException('No LLM provider configured');
        }

        return new AgentRunner(
            llm: $this->llm,
            memory: $this->memory,
            tools: $this->tools ?? ToolRegistry::new(),
            systemPrompt: $this->systemPrompt,
            config: $this->config,
        );
    }

    private function memoryClone(MemoryInterface $memory): MemoryInterface
    {
        return $memory;
    }
}
