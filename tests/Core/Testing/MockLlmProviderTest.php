<?php declare(strict_types=1);

namespace AgentRs\Tests\Core\Testing;

use AgentRs\Core\CompletionRequest;
use AgentRs\Core\CompletionResponse;
use AgentRs\Core\StopReason;
use AgentRs\Core\Testing\MockLlmProvider;
use PHPUnit\Framework\TestCase;

final class MockLlmProviderTest extends TestCase
{
    public function testMockProviderReturnsQueuedResponses(): void
    {
        $provider = MockLlmProvider::withTextResponses(['first', 'second']);
        $request = new CompletionRequest([], null, '', null, null, false, null);

        self::assertSame('first', $provider->complete($request)->message->textContent());
        self::assertSame('second', $provider->complete($request)->message->textContent());
    }

    public function testMockProviderStreamsWhitespaceTokens(): void
    {
        $provider = MockLlmProvider::withResponses([
            CompletionResponse::text('hello from mock'),
        ]);
        $request = new CompletionRequest([], null, '', null, null, true, null);

        $chunks = iterator_to_array($provider->stream($request));

        self::assertCount(4, $chunks);
        self::assertSame('hello ', $chunks[0]->delta);
        self::assertSame('from ', $chunks[1]->delta);
        self::assertSame('mock ', $chunks[2]->delta);
        self::assertTrue($chunks[3]->finishReason?->is(StopReason::STOP));
    }
}
