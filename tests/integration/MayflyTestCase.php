<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Tests\integration;

use Carbon\Carbon;
use ErnestDefoe\Mayfly\Purge;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;

/**
 * Users: 1 admin, 2 ana, 3 bob, 4 cat, 5 dan (all members; dan is in no conversation). Dialog 1: ana and bob, no messages yet.
 * Dialog 2: ana, bob and cat. Messages are sent through the API, as members send them, so every event
 * fires; the clock is moved with Carbon::setTestNow.
 */
abstract class MayflyTestCase extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-28 12:00:00');

        $this->extension('flarum-messages', 'ernestdefoe-mayfly');

        $user = fn (int $id, string $name) => ['id' => $id, 'username' => $name, 'email' => "$name@machine.local", 'is_email_confirmed' => 1];
        $member = fn (int $dialog, int $user) => ['dialog_id' => $dialog, 'user_id' => $user, 'joined_at' => Carbon::now(), 'last_read_message_id' => 0];

        $this->prepareDatabase([
            User::class => [$user(2, 'ana'), $user(3, 'bob'), $user(4, 'cat'), $user(5, 'dan')],
            'group_user' => [['user_id' => 2, 'group_id' => 3], ['user_id' => 3, 'group_id' => 3], ['user_id' => 4, 'group_id' => 3], ['user_id' => 5, 'group_id' => 3]],
            'dialogs' => [
                ['id' => 1, 'type' => 'direct', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
                ['id' => 2, 'type' => 'direct', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ],
            'dialog_user' => [$member(1, 2), $member(1, 3), $member(2, 2), $member(2, 3), $member(2, 4)],
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** @return array{0: int, 1: array<string, mixed>|null} */
    protected function call(string $method, string $path, int $actor, ?array $body = null, array $query = []): array
    {
        $request = $this->request($method, $path, ['authenticatedAs' => $actor] + ($body !== null ? ['json' => $body] : []))
            ->withQueryParams($query)
            ->withAttribute('bypassThrottling', true);

        $response = $this->send($request);

        return [$response->getStatusCode(), json_decode((string) $response->getBody(), true)];
    }

    /** Sends a message in a dialog and returns its id. */
    protected function sendMessage(int $actor, int $dialog, string $text = 'Hello'): int
    {
        [$status, $body] = $this->call('POST', '/api/dialog-messages', $actor, ['data' => [
            'type' => 'dialog-messages',
            'attributes' => ['content' => $text],
            'relationships' => ['dialog' => ['data' => ['type' => 'dialogs', 'id' => (string) $dialog]]],
        ]]);

        $this->assertSame(201, $status, json_encode($body) ?: '');

        return (int) $body['data']['id'];
    }

    /** @return array{0: int, 1: array<string, mixed>|null} */
    protected function setTimer(int $actor, int $dialog, int $seconds, string $mode = 'sent'): array
    {
        return $this->call('PATCH', "/api/dialogs/$dialog", $actor, ['data' => [
            'type' => 'dialogs',
            'id' => (string) $dialog,
            'attributes' => ['mayflyTimer' => ['seconds' => $seconds, 'mode' => $mode]],
        ]]);
    }

    protected function read(int $actor, int $dialog, int $upTo): void
    {
        [$status, $body] = $this->call('PATCH', "/api/dialogs/$dialog", $actor, ['data' => [
            'type' => 'dialogs',
            'id' => (string) $dialog,
            'attributes' => ['lastReadMessageId' => $upTo],
        ]]);

        $this->assertSame(200, $status, json_encode($body) ?: '');
    }

    /** @return int[] the ids of the messages this member sees in a dialog */
    protected function visible(int $actor, int $dialog): array
    {
        [$status, $body] = $this->call('GET', '/api/dialog-messages', $actor, null, ['filter' => ['dialog' => (string) $dialog]]);

        $this->assertSame(200, $status, json_encode($body) ?: '');

        return array_map(fn (array $row) => (int) $row['id'], $body['data']);
    }

    protected function travel(int $seconds): void
    {
        Carbon::setTestNow(Carbon::now()->addSeconds($seconds));
    }

    protected function purge(): int
    {
        return $this->app()->getContainer()->make(Purge::class)->run();
    }

    protected function messageExists(int $id): bool
    {
        return $this->database()->table('dialog_messages')->where('id', $id)->exists();
    }
}
