<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Tests\integration\api;

use ErnestDefoe\Mayfly\Tests\integration\MayflyTestCase;
use PHPUnit\Framework\Attributes\Test;

class SentModeTest extends MayflyTestCase
{
    #[Test]
    public function a_message_disappears_a_set_time_after_it_was_sent(): void
    {
        $this->assertSame(200, $this->setTimer(2, 1, 300)[0]);
        $id = $this->sendMessage(2, 1);

        $row = $this->database()->table('ephemeral_message_expiry')->where('message_id', $id)->first();
        $this->assertSame('sent', $row->mode);
        $this->assertSame('2026-11-28 12:05:00', substr((string) $row->expires_at, 0, 19));

        $this->travel(299);
        $this->assertSame([$id], $this->visible(3, 1));

        // Gone for everyone the moment its time is up, before the scheduled delete reaches it.
        $this->travel(2);
        $this->assertSame([], $this->visible(3, 1));
        $this->assertSame([], $this->visible(2, 1));
        $this->assertTrue($this->messageExists($id));

        $this->assertSame(1, $this->purge());
        $this->assertFalse($this->messageExists($id));
        $this->assertFalse($this->database()->table('ephemeral_message_expiry')->where('message_id', $id)->exists());
    }

    #[Test]
    public function messages_sent_before_the_timer_was_on_never_disappear(): void
    {
        $before = $this->sendMessage(2, 1, 'Before');
        $this->setTimer(3, 1, 300);
        $after = $this->sendMessage(3, 1, 'After');

        $this->assertFalse($this->database()->table('ephemeral_message_expiry')->where('message_id', $before)->exists());

        $this->travel(86400 * 60);
        $this->purge();

        $this->assertTrue($this->messageExists($before));
        $this->assertFalse($this->messageExists($after));
        $this->assertSame([$before], $this->visible(2, 1));
    }

    #[Test]
    public function a_new_timer_leaves_messages_already_sent_with_the_one_they_had(): void
    {
        $this->setTimer(2, 1, 86400);
        $first = $this->sendMessage(2, 1);
        $this->setTimer(2, 1, 300);
        $second = $this->sendMessage(2, 1);

        $this->travel(301);
        $this->purge();

        $this->assertTrue($this->messageExists($first));
        $this->assertFalse($this->messageExists($second));
    }

    #[Test]
    public function the_api_gives_the_reader_the_timer(): void
    {
        $this->setTimer(2, 1, 3600);
        $id = $this->sendMessage(2, 1);

        [, $body] = $this->call('GET', "/api/dialog-messages/$id", 3);
        $attributes = $body['data']['attributes'];

        $this->assertSame(3600, $attributes['mayflySeconds']);
        $this->assertSame('sent', $attributes['mayflyMode']);
        $this->assertStringStartsWith('2026-11-28T13:00:00', $attributes['mayflyEndsAt']);
        $this->assertStringStartsWith('2026-11-28T13:00:00', $attributes['mayflyMaxAt']);
    }

    #[Test]
    public function an_untimed_message_has_no_timer_attributes(): void
    {
        $id = $this->sendMessage(2, 1);

        [, $body] = $this->call('GET', "/api/dialog-messages/$id", 3);

        $this->assertNull($body['data']['attributes']['mayflySeconds']);
        $this->assertNull($body['data']['attributes']['mayflyEndsAt']);
    }

    #[Test]
    public function the_conversation_list_never_shows_an_expired_message_before_it_is_deleted(): void
    {
        $this->setTimer(2, 1, 300);
        $id = $this->sendMessage(2, 1, 'Gone soon');
        $this->travel(301);

        [$status, $body] = $this->call('GET', '/api/dialogs', 3, null, ['include' => 'lastMessage']);

        $this->assertSame(200, $status);
        $this->assertStringNotContainsString('Gone soon', json_encode($body) ?: '');
        $this->assertNotContains((string) $id, array_column($body['included'] ?? [], 'id'));
    }
}
