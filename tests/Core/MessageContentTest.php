<?php declare(strict_types=1);

namespace AgentRs\Tests\Core;

use AgentRs\Core\ContentPart;
use AgentRs\Core\Message;
use AgentRs\Core\MessageContent;
use AgentRs\Core\ToolContent;
use AgentRs\Core\ToolOutput;
use PHPUnit\Framework\TestCase;

final class MessageContentTest extends TestCase
{
    public function testMultipartMessageProjectsToText(): void
    {
        $content = MessageContent::parts([
            ContentPart::text('alpha'),
            ContentPart::json(['beta' => 2]),
            ContentPart::resource('file:///tmp/example.txt', 'gamma'),
            ContentPart::image('raw-image'),
        ]);

        self::assertSame("alpha\n{\"beta\":2}\ngamma", $content->asText());
    }

    public function testToolResultStoresTextProjectionAndMetadata(): void
    {
        $output = new ToolOutput([
            ToolContent::text('first line'),
            ToolContent::resource('file:///report.txt', 'second line'),
            ToolContent::image('data', 'image/png'),
        ]);

        $message = Message::toolResult('call-1', 'calculator', $output);

        self::assertSame('first line' . "\n" . 'second line', $message->textContent());
        self::assertSame('calculator', $message->metadata['tool_name']);
        self::assertSame('call-1', $message->toolCallId);
    }
}
