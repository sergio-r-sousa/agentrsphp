<?php declare(strict_types=1);

namespace AgentRs\Tests\Mcp;

use AgentRs\Mcp\McpMessage;
use PHPUnit\Framework\TestCase;

final class McpMessageTest extends TestCase
{
    public function testEmptyParamsCanBeOmittedFromJsonRpcMessage(): void
    {
        $message = new McpMessage(
            id: 1,
            method: 'tools/list',
            params: null,
        );

        self::assertSame(
            [
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'tools/list',
            ],
            $message->toArray(),
        );
    }
}
