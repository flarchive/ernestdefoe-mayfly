<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Tests\integration\api;

use ErnestDefoe\Mayfly\Copies\DeleteAiHelperTriage;
use ErnestDefoe\Mayfly\Copies\DeleteRosettaTranslations;
use ErnestDefoe\Mayfly\Event\MessagesExpiring;
use ErnestDefoe\Mayfly\Tests\integration\MayflyTestCase;
use Illuminate\Database\Schema\Blueprint;
use PHPUnit\Framework\Attributes\Test;

class PurgeTest extends MayflyTestCase
{
    #[Test]
    public function the_conversation_points_at_what_is_left_and_stays_when_nothing_is(): void
    {
        $kept = $this->sendMessage(2, 1, 'Kept');
        $this->setTimer(2, 1, 300);
        $this->travel(60);
        $first = $this->sendMessage(3, 1, 'Goes');
        $second = $this->sendMessage(2, 1, 'Goes too');

        $this->travel(301);
        $this->assertSame(2, $this->purge());

        $dialog = $this->database()->table('dialogs')->find(1);
        $this->assertSame($kept, (int) $dialog->first_message_id);
        $this->assertSame($kept, (int) $dialog->last_message_id);
        $this->assertSame(2, (int) $dialog->last_message_user_id);
        $this->assertFalse($this->messageExists($first) || $this->messageExists($second));

        // Everything gone: the conversation stays, in its place in the list.
        $this->database()->table('dialog_messages')->where('id', $kept)->delete();
        $this->setTimer(2, 1, 300);
        $last = $this->sendMessage(2, 1, 'Last');
        $at = $this->database()->table('dialogs')->where('id', 1)->value('last_message_at');
        $this->travel(301);
        $this->purge();

        $dialog = $this->database()->table('dialogs')->find(1);
        $this->assertNotNull($dialog, 'the conversation stays');
        $this->assertNull($dialog->first_message_id);
        $this->assertNull($dialog->last_message_id);
        $this->assertNull($dialog->last_message_user_id);
        $this->assertSame((string) $at, (string) $dialog->last_message_at);
        $this->assertFalse($this->messageExists($last));

        [$status, $body] = $this->call('GET', '/api/dialogs', 3);
        $this->assertSame(200, $status);
        $this->assertContains('1', array_column($body['data'], 'id'));
    }

    #[Test]
    public function its_notifications_and_mentions_go_with_it(): void
    {
        $this->setTimer(2, 1, 300);
        $id = $this->sendMessage(2, 1);

        // flarum/messages sends this one as an email only; a forum that adds an alert for it stores a row.
        $this->database()->table('notifications')->insert(['user_id' => 3, 'from_user_id' => 2, 'type' => 'messageReceived', 'subject_id' => $id, 'created_at' => '2026-11-28 12:00:00']);

        $this->database()->table('dialog_message_mentions_user')->insert(['dialog_message_id' => $id, 'mentions_user_id' => 3]);

        $this->travel(301);
        $this->purge();

        $this->assertSame(0, $this->database()->table('notifications')->where('subject_id', $id)->where('type', 'messageReceived')->count());
        // Mentions go by core's own cascade, which MySQL and PostgreSQL enforce and SQLite may not.
        if ($this->database()->getDriverName() !== 'sqlite') {
            $this->assertSame(0, $this->database()->table('dialog_message_mentions_user')->where('dialog_message_id', $id)->count());
        }
        $this->assertSame(0, $this->database()->table('ephemeral_reads')->where('message_id', $id)->count());
    }

    #[Test]
    public function other_messages_and_notifications_are_left_alone(): void
    {
        $plain = $this->sendMessage(3, 1);
        $this->setTimer(2, 2, 300);
        $timed = $this->sendMessage(2, 2);

        $this->database()->table('notifications')->insert([
            ['user_id' => 2, 'from_user_id' => 3, 'type' => 'messageReceived', 'subject_id' => $plain, 'created_at' => '2026-11-28 12:00:00'],
            // A post with the same id as the expiring message: another subject entirely.
            ['user_id' => 2, 'from_user_id' => 3, 'type' => 'postLiked', 'subject_id' => $timed, 'created_at' => '2026-11-28 12:00:00'],
        ]);

        $this->travel(301);
        $this->purge();

        $this->assertTrue($this->messageExists($plain));
        $this->assertFalse($this->messageExists($timed));
        $this->assertSame(1, $this->database()->table('notifications')->where('subject_id', $plain)->count());
        $this->assertSame(1, $this->database()->table('notifications')->where('type', 'postLiked')->count());
    }

    #[Test]
    public function it_works_through_more_than_one_batch(): void
    {
        $this->setTimer(2, 1, 300);

        $this->app();
        $ids = [];
        for ($i = 0; $i < 3; $i++) {
            $ids[] = $this->sendMessage($i % 2 ? 3 : 2, 1, "Message $i");
        }

        $this->travel(301);
        $purge = $this->app()->getContainer()->make(\ErnestDefoe\Mayfly\Purge::class);

        $this->assertSame(3, $purge->run());
        $this->assertSame(0, $purge->run());
    }

    #[Test]
    public function rosettas_translations_and_ai_helpers_triage_rows_are_deleted(): void
    {
        $this->app();
        $schema = $this->database()->getSchemaBuilder();

        $schema->create('rosetta_translations', function (Blueprint $table) {
            $table->increments('id');
            $table->string('type', 24);
            $table->unsignedInteger('item_id');
            $table->string('locale', 16);
        });
        $schema->create('ai_helper_triage', function (Blueprint $table) {
            $table->increments('id');
            $table->string('source', 16);
            $table->unsignedInteger('post_id');
        });

        $this->database()->table('rosetta_translations')->insert([
            ['type' => 'message', 'item_id' => 10, 'locale' => 'de'],
            ['type' => 'post', 'item_id' => 10, 'locale' => 'de'],
            ['type' => 'message', 'item_id' => 11, 'locale' => 'de'],
        ]);
        $this->database()->table('ai_helper_triage')->insert([
            ['source' => 'dm', 'post_id' => 10],
            ['source' => 'post', 'post_id' => 10],
        ]);

        $event = new MessagesExpiring([10]);
        $this->app()->getContainer()->make(DeleteRosettaTranslations::class)->handle($event);
        $this->app()->getContainer()->make(DeleteAiHelperTriage::class)->handle($event);

        $this->assertSame([['post', 10], ['message', 11]], $this->database()->table('rosetta_translations')->orderBy('id')->get()->map(fn ($r) => [$r->type, (int) $r->item_id])->all());
        $this->assertSame(['post'], $this->database()->table('ai_helper_triage')->pluck('source')->all());

        $schema->drop('rosetta_translations');
        $schema->drop('ai_helper_triage');
    }
}
