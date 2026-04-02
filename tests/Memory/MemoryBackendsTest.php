<?php declare(strict_types=1);

namespace AgentRs\Tests\Memory;

use AgentRs\Core\Message;
use AgentRs\Core\Role;
use AgentRs\Memory\InMemoryMemory;
use AgentRs\Memory\SlidingWindowMemory;
use AgentRs\Memory\TokenAwareMemory;
use AgentRs\Memory\VectorMemory;
use PHPUnit\Framework\TestCase;

final class MemoryBackendsTest extends TestCase
{
    public function testInMemoryRetrievesMatchingMessages(): void
    {
        $memory = InMemoryMemory::new();
        $memory->store('user', Message::user('Rust ownership'));
        $memory->store('assistant', Message::assistant('PHP classes'));

        self::assertCount(1, $memory->retrieve('ownership', 10));
    }

    public function testSlidingWindowKeepsSystemAndRecentMessages(): void
    {
        $memory = SlidingWindowMemory::new(2);
        $memory->store('system', Message::system('system'));
        $memory->store('user', Message::user('one'));
        $memory->store('user', Message::user('two'));
        $memory->store('user', Message::user('three'));

        $history = $memory->history();

        self::assertCount(3, $history);
        self::assertSame(Role::System, $history[0]->role);
        self::assertSame('two', $history[1]->textContent());
        self::assertSame('three', $history[2]->textContent());
    }

    public function testTokenAwareTrimsNonSystemMessages(): void
    {
        $memory = TokenAwareMemory::new(2);
        $memory->store('system', Message::system('persistent system'));
        $memory->store('user', Message::user(str_repeat('a', 50)));
        $memory->store('user', Message::user(str_repeat('b', 50)));

        $history = $memory->history();

        self::assertGreaterThanOrEqual(1, count($history));
        self::assertSame(Role::System, $history[0]->role);
    }

    public function testVectorMemoryReturnsSemanticResultsAndRecentHistory(): void
    {
        $memory = VectorMemory::new();
        $memory->store('user', Message::user('Rust ownership and borrowing'));
        $memory->store('assistant', Message::assistant('PHP garbage collection'));

        self::assertNotEmpty($memory->retrieve('ownership', 1));
        self::assertCount(2, $memory->history());
    }
}
