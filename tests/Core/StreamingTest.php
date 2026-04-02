<?php declare(strict_types=1);

namespace AgentRs\Tests\Core;

use AgentRs\Core\StopReason;
use AgentRs\Core\Streaming;
use AgentRs\Core\Error\InvalidStreamException;
use PHPUnit\Framework\TestCase;

final class StreamingTest extends TestCase
{
    public function testParseSseChunkMapsDeltaAndToolCalls(): void
    {
        $chunk = Streaming::parseSseChunk(<<<TEXT
data: {"choices":[{"delta":{"content":"hi","tool_calls":[{"index":0,"id":"call_1","function":{"name":"calculator","arguments":"{\"expression\":\"2+2\"}"}}]},"finish_reason":"tool_calls"}]}

TEXT);

        self::assertNotNull($chunk);
        self::assertSame('hi', $chunk->delta);
        self::assertNotNull($chunk->toolCallDelta);
        self::assertCount(1, $chunk->toolCallDelta);
        self::assertSame('calculator', $chunk->toolCallDelta[0]->name);
        self::assertSame('{"expression":"2+2"}', $chunk->toolCallDelta[0]->argumentsDelta);
        self::assertTrue($chunk->finishReason?->is(StopReason::TOOL_USE));
    }

    public function testParseSseChunkReturnsNullForDone(): void
    {
        self::assertNull(Streaming::parseSseChunk("data: [DONE]\n"));
    }

    public function testParseSseChunkRejectsInvalidJson(): void
    {
        $this->expectException(InvalidStreamException::class);

        Streaming::parseSseChunk("data: {invalid}\n");
    }
}
