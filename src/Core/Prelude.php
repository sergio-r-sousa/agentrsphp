<?php declare(strict_types=1);

namespace AgentRs\Core;

use AgentRs\Core\Testing\MockLlmProvider;

final class Prelude
{
    private function __construct()
    {
    }

    public static function mockProvider(): MockLlmProvider
    {
        return MockLlmProvider::new();
    }
}
