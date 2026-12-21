<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Tests\integration\api;

use ErnestDefoe\Mayfly\Tests\integration\MayflyTestCase;
use PHPUnit\Framework\Attributes\Test;

class ReadModeTest extends MayflyTestCase
{
    #[Test]
    public function the_countdown_starts_when_the_recipient_reads_it(): void
    {
        $this->setTimer(2, 1, 300, 'read');
        $id = $this->sendMessage(2, 1);

        $this->assertNull($this->database()->table('ephemeral_message_expiry')->where('message_id', $id)->value('expires_at'));

        // Unread, it waits: an hour later it is still there.
        $this->travel(3600);
        $this->purge();
        $this->assertSame([$id], $this->visible(2, 1));

        [, $body] = $this->call('GET', "/api/dialog-messages/$id", 3);
        $this->assertNull($body['data']['attributes']['mayflyEndsAt'], 'starts when read');

        $this->read(3, 1, $id);

        $this->assertNotNull($this->database()->table('ephemeral_message_expiry')->where('message_id', $id)->value('expires_at'));
        $this->assertSame(1, $this->database()->table('ephemeral_reads')->where('message_id', $id)->where('user_id', 3)->count());

        $this->travel(299);
        $this->assertSame([$id], $this->visible(2, 1));

        $this->travel(2);
        $this->assertSame([], $this->visible(3, 1));
        $this->assertSame([], $this->visible(2, 1));
        $this->assertSame(1, $this->purge());
        $this->assertFalse($this->messageExists($id));
    }

    #[Test]
    public function the_authors_own_read_state_does_not_start_it(): void
    {
        $this->setTimer(2, 1, 300, 'read');
        $id = $this->sendMessage(2, 1);

        // Sending marks the dialog read for its author.
        $this->assertSame(0, $this->database()->table('ephemeral_reads')->where('message_id', $id)->count());
        $this->assertNull($this->database()->table('ephemeral_message_expiry')->where('message_id', $id)->value('expires_at'));
    }

    #[Test]
    public function in_a_group_it_waits_for_every_member_and_each_copy_goes_on_its_own_clock(): void
    {
        $this->setTimer(2, 2, 300, 'read');
        $id = $this->sendMessage(2, 2);

        $this->read(3, 2, $id);
        $this->assertNull($this->database()->table('ephemeral_message_expiry')->where('message_id', $id)->value('expires_at'));

        $this->travel(301);

        // Bob's copy has gone; Cat hasn't read it yet, so hers and Ana's are still there.
        $this->assertSame([], $this->visible(3, 2));
        $this->assertSame([$id], $this->visible(4, 2));
        $this->assertSame([$id], $this->visible(2, 2));
        $this->assertSame(0, $this->purge());

        $this->read(4, 2, $id);
        $this->travel(301);

        $this->assertSame([], $this->visible(2, 2));
        $this->assertSame(1, $this->purge());
    }

    #[Test]
    public function in_a_group_it_does_not_wait_for_a_member_who_left(): void
    {
        // flarum/messages 2.1 keeps a leaver's dialog_user row, with left_at set.
        $this->setTimer(2, 2, 300, 'read');
        $id = $this->sendMessage(2, 2);
        $this->database()->table('dialog_user')->where('dialog_id', 2)->where('user_id', 4)->update(['left_at' => date('Y-m-d H:i:s')]);

        $this->read(3, 2, $id);

        $this->assertNotNull($this->database()->table('ephemeral_message_expiry')->where('message_id', $id)->value('expires_at'), 'Cat left, so Bob was the last to read it');
        $this->travel(301);
        $this->assertSame(1, $this->purge());
    }

    #[Test]
    public function the_safety_cap_deletes_it_when_nobody_reads_it(): void
    {
        $this->setting('ernestdefoe-mayfly.max_seconds', 86400);
        $this->setTimer(2, 1, 300, 'read');
        $id = $this->sendMessage(2, 1);

        $this->travel(86399);
        $this->assertSame(0, $this->purge());

        $this->travel(2);
        $this->assertSame([], $this->visible(2, 1));
        $this->assertSame(1, $this->purge());
        $this->assertFalse($this->messageExists($id));
    }

    #[Test]
    public function a_deleted_member_is_no_longer_waited_for(): void
    {
        $this->setTimer(2, 2, 300, 'read');
        $id = $this->sendMessage(2, 2);
        $this->read(3, 2, $id);

        [$status] = $this->call('DELETE', '/api/users/4', 1);
        $this->assertSame(204, $status);

        $this->assertNotNull($this->database()->table('ephemeral_message_expiry')->where('message_id', $id)->value('expires_at'));

        $this->travel(301);
        $this->assertSame(1, $this->purge());
    }

    #[Test]
    public function with_from_reading_turned_off_timers_count_from_sending(): void
    {
        // Set while "from reading" was allowed; the admin has since turned it off.
        $this->setting('ernestdefoe-mayfly.read_mode', false);
        $this->prepareDatabase(['ephemeral_dialogs' => [['dialog_id' => 1, 'seconds' => 300, 'mode' => 'read', 'set_at' => '2026-11-28 11:00:00']]]);

        $id = $this->sendMessage(2, 1);

        $this->assertSame('sent', $this->database()->table('ephemeral_message_expiry')->where('message_id', $id)->value('mode'));
    }
}
