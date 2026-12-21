<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Tests\integration\api;

use ErnestDefoe\Mayfly\Tests\integration\MayflyTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * flarum/testing fails any request that repeats a query shape more than five times; with twenty
 * disappearing messages, an N+1 in the timer fields would show here.
 */
class QueryCountTest extends MayflyTestCase
{
    #[Test]
    public function twenty_timed_messages_list_without_a_query_each(): void
    {
        $this->setTimer(2, 2, 3600, 'read');

        $last = 0;
        for ($i = 0; $i < 20; $i++) {
            $last = $this->sendMessage($i % 2 ? 3 : 2, 2, "Message $i");
        }

        $this->read(4, 2, $last);
        $this->read(3, 2, $last);

        $this->assertCount(20, $this->visible(4, 2));
        $this->assertCount(20, $this->visible(2, 2));

        [$status] = $this->call('GET', '/api/dialogs', 3);
        $this->assertSame(200, $status);

        [$status, $body] = $this->call('GET', '/api/mayfly-expiries', 2, null, ['filter' => ['messages' => implode(',', range($last - 19, $last))]]);
        $this->assertSame(200, $status);
        $this->assertCount(20, $body['data']);
    }

    #[Test]
    public function a_page_of_twenty_costs_no_more_queries_than_a_page_of_one(): void
    {
        $this->setTimer(2, 2, 3600, 'read');

        $ids = [];
        for ($i = 0; $i < 20; $i++) {
            $ids[] = $this->sendMessage($i % 2 ? 3 : 2, 2, "Message $i");
        }
        $this->read(4, 2, end($ids));

        // Twenty more conversations of ana's, each with a timer, for the conversation list.
        $now = \Carbon\Carbon::now();
        for ($id = 10; $id < 30; $id++) {
            $this->database()->table('dialogs')->insert(['id' => $id, 'type' => 'direct', 'created_at' => $now, 'updated_at' => $now, 'last_message_at' => $now]);
            $this->database()->table('dialog_user')->insert([['dialog_id' => $id, 'user_id' => 2, 'joined_at' => $now, 'last_read_message_id' => 0], ['dialog_id' => $id, 'user_id' => 5, 'joined_at' => $now, 'last_read_message_id' => 0]]);
            $this->database()->table('ephemeral_dialogs')->insert(['dialog_id' => $id, 'seconds' => 3600, 'mode' => 'read', 'set_at' => $now]);
        }

        $queries = 0;
        $this->database()->listen(function () use (&$queries) {
            $queries++;
        });

        $count = function (string $path, array $query, int $actor = 4) use (&$queries): int {
            $this->call('GET', $path, $actor, null, $query);
            $queries = 0;
            [$status] = $this->call('GET', $path, $actor, null, $query);
            $this->assertSame(200, $status);

            return $queries;
        };

        $messages = fn (int $limit) => $count('/api/dialog-messages', ['filter' => ['dialog' => '2'], 'page' => ['limit' => $limit]]);
        $dialogs = fn (int $limit) => $count('/api/dialogs', ['page' => ['limit' => $limit]], 2);
        $expiries = fn (int $n) => $count('/api/mayfly-expiries', ['filter' => ['messages' => implode(',', array_slice($ids, 0, $n))]]);

        // Two, not one: a single message has one author, two have both, and core loads each author's groups.
        $this->assertSame($messages(2), $messages(20), 'messages');
        $this->assertSame($dialogs(1), $dialogs(20), 'dialogs');
        $this->assertSame($expiries(1), $expiries(20), 'expiries');
    }
}
