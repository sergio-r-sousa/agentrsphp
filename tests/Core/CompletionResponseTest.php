<?php declare(strict_types=1);

namespace AgentRs\Tests\Core;

use AgentRs\Core\CompletionResponse;
use AgentRs\Core\StopReason;
use PHPUnit\Framework\TestCase;

final class CompletionResponseTest extends TestCase
{
    public function testTextFactoryBuildsPlainAssistantResponse(): void
    {
        $response = CompletionResponse::text('hello');

        self::assertSame('hello', $response->message->textContent());
        self::assertTrue($response->stopReason->is(StopReason::STOP));
        self::assertNull($response->message->toolCalls);
    }

    public function testToolCallFactoryBuildsAssistantToolRequest(): void
    {
        $response = CompletionResponse::toolCall('calculator', ['expression' => '2 + 2']);

        self::assertTrue($response->stopReason->is(StopReason::TOOL_USE));
        self::assertNotNull($response->message->toolCalls);
        self::assertCount(1, $response->message->toolCalls);
        self::assertSame('calculator', $response->message->toolCalls[0]->name);
        self::assertSame(['expression' => '2 + 2'], $response->message->toolCalls[0]->arguments);
        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $response->message->toolCalls[0]->id,
        );
    }
}
