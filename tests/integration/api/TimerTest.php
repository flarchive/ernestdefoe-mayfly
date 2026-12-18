<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Tests\integration\api;

use ErnestDefoe\Mayfly\Tests\integration\MayflyTestCase;
use PHPUnit\Framework\Attributes\Test;

class TimerTest extends MayflyTestCase
{
    #[Test]
    public function either_member_sets_the_timer_and_it_is_announced(): void
    {
        [$status, $body] = $this->setTimer(3, 1, 86400, 'read');

        $this->assertSame(200, $status, json_encode($body) ?: '');
        $this->assertSame(86400, $body['data']['attributes']['mayflySeconds']);
        $this->assertSame('read', $body['data']['attributes']['mayflyMode']);

        [, $body] = $this->call('GET', '/api/dialogs/1', 2);
        $events = $body['data']['attributes']['mayflyEvents'];

        $this->assertCount(1, $events);
        $this->assertSame('bob', $events[0]['name']);
        $this->assertSame(86400, $events[0]['seconds']);
        $this->assertSame('read', $events[0]['mode']);
        $this->assertNull($events[0]['afterId']);

        // The announcement is not a message: nothing to notify or email about.
        $this->assertSame(0, $this->database()->table('dialog_messages')->where('dialog_id', 1)->count());
        $this->assertSame(0, $this->database()->table('notifications')->count());

        // A later change is placed after the last message sent before it.
        $id = $this->sendMessage(2, 1);
        $this->travel(11);
        $this->setTimer(2, 1, 3600);
        [, $body] = $this->call('GET', '/api/dialogs/1', 2);
        $this->assertSame((string) $id, $body['data']['attributes']['mayflyEvents'][1]['afterId']);
    }

    #[Test]
    public function turning_it_off_is_announced_and_setting_the_same_timer_again_is_not(): void
    {
        $this->setTimer(2, 1, 300);
        $this->setTimer(2, 1, 300);
        $this->setTimer(2, 1, 0);

        $this->assertSame([300, 0], $this->database()->table('ephemeral_events')->orderBy('id')->pluck('seconds')->map(fn ($s) => (int) $s)->all());
        $this->assertFalse($this->database()->table('ephemeral_dialogs')->where('dialog_id', 1)->exists());

        $id = $this->sendMessage(2, 1);
        $this->assertFalse($this->database()->table('ephemeral_message_expiry')->where('message_id', $id)->exists());
    }

    #[Test]
    public function only_the_timers_on_offer_are_accepted(): void
    {
        $this->setting('ernestdefoe-mayfly.max_seconds', 86400);

        $this->assertSame(422, $this->setTimer(2, 1, 999)[0]);
        $this->assertSame(422, $this->setTimer(2, 1, 604800)[0], 'longer than the maximum');
        $this->assertSame(422, $this->setTimer(2, 1, 300, 'whenever')[0]);
        $this->assertSame(200, $this->setTimer(2, 1, 86400)[0]);
    }

    #[Test]
    public function from_reading_is_refused_when_the_admin_turned_it_off(): void
    {
        $this->setting('ernestdefoe-mayfly.read_mode', false);

        $this->assertSame(422, $this->setTimer(2, 1, 300, 'read')[0]);
    }

    #[Test]
    public function members_without_the_permission_cannot_set_one(): void
    {
        $this->database()->table('group_permission')->where('permission', 'ernestdefoe-mayfly.setTimer')->delete();

        [$status] = $this->setTimer(2, 1, 300);
        $this->assertSame(422, $status);

        [, $body] = $this->call('GET', '/api/dialogs/1', 2);
        $this->assertFalse($body['data']['attributes']['mayflyCanSet']);
    }

    #[Test]
    public function a_member_who_may_no_longer_write_in_the_conversation_cannot_set_one(): void
    {
        $this->database()->table('group_permission')->where('permission', 'dialog.sendMessage')->delete();

        [$status] = $this->setTimer(2, 1, 300);

        $this->assertSame(403, $status);
        $this->assertFalse($this->database()->table('ephemeral_events')->where('dialog_id', 1)->exists());
    }

    #[Test]
    public function one_member_can_change_it_once_every_few_seconds(): void
    {
        $change = fn (int $seconds) => $this->send($this->request('PATCH', '/api/dialogs/1', ['authenticatedAs' => 2, 'json' => ['data' => [
            'type' => 'dialogs',
            'id' => '1',
            'attributes' => ['mayflyTimer' => ['seconds' => $seconds, 'mode' => 'sent']],
        ]]]))->getStatusCode();

        $this->assertSame(200, $change(300));
        $this->assertSame(429, $change(3600));

        $this->travel(11);
        $this->assertSame(200, $change(3600));
    }

    #[Test]
    public function an_outsider_cannot_set_the_timer_of_someone_elses_conversation(): void
    {
        [$status] = $this->setTimer(4, 1, 300);

        $this->assertContains($status, [403, 404]);
        $this->assertFalse($this->database()->table('ephemeral_dialogs')->where('dialog_id', 1)->exists());
    }

    #[Test]
    public function a_forced_timer_applies_everywhere_and_cannot_be_changed(): void
    {
        $this->setting('ernestdefoe-mayfly.forced_seconds', 3600);

        $id = $this->sendMessage(2, 1);
        $this->assertSame(3600, (int) $this->database()->table('ephemeral_message_expiry')->where('message_id', $id)->value('seconds'));

        [, $body] = $this->call('GET', '/api/dialogs/1', 2);
        $this->assertTrue($body['data']['attributes']['mayflyForced']);
        $this->assertFalse($body['data']['attributes']['mayflyCanSet']);
        $this->assertSame(3600, $body['data']['attributes']['mayflySeconds']);

        $this->assertSame(422, $this->setTimer(2, 1, 0)[0]);
    }

    #[Test]
    public function new_conversations_start_with_the_default_timer(): void
    {
        $this->setting('ernestdefoe-mayfly.default_seconds', 3600);

        [$status, $body] = $this->call('POST', '/api/dialog-messages', 3, ['data' => [
            'type' => 'dialog-messages',
            'attributes' => ['content' => 'Hi Dan', 'users' => [['id' => 5]]],
        ]]);

        $this->assertSame(201, $status, json_encode($body) ?: '');

        $dialog = (int) $body['data']['relationships']['dialog']['data']['id'];
        $this->assertSame(3600, (int) $this->database()->table('ephemeral_dialogs')->where('dialog_id', $dialog)->value('seconds'));
        $this->assertTrue($this->database()->table('ephemeral_message_expiry')->where('message_id', (int) $body['data']['id'])->exists());

        // Conversations that already existed keep having none.
        $this->assertFalse($this->database()->table('ephemeral_dialogs')->where('dialog_id', 1)->exists());
    }

    #[Test]
    public function with_the_feature_off_new_messages_never_disappear_but_timed_ones_still_do(): void
    {
        $this->prepareDatabase(['ephemeral_dialogs' => [['dialog_id' => 1, 'seconds' => 300, 'mode' => 'sent', 'set_at' => '2026-11-28 11:00:00']]]);
        $this->setting('ernestdefoe-mayfly.enabled', false);

        $id = $this->sendMessage(2, 1);

        $this->assertFalse($this->database()->table('ephemeral_message_expiry')->where('message_id', $id)->exists());
        $this->assertSame(422, $this->setTimer(2, 1, 300)[0]);
    }

    #[Test]
    public function the_forum_lists_the_choices_up_to_the_maximum(): void
    {
        $this->setting('ernestdefoe-mayfly.max_seconds', 86400);

        [, $body] = $this->call('GET', '/api', 2);

        $this->assertSame([300, 3600, 86400], $body['data']['attributes']['mayflyOptions']);
        $this->assertTrue($body['data']['attributes']['mayflyReadMode']);
    }
}
