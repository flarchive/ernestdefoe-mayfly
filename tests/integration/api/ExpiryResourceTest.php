<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Tests\integration\api;

use ErnestDefoe\Mayfly\Tests\integration\MayflyTestCase;
use PHPUnit\Framework\Attributes\Test;

class ExpiryResourceTest extends MayflyTestCase
{
    #[Test]
    public function an_open_conversation_learns_which_messages_are_left_and_when_they_go(): void
    {
        $this->setTimer(2, 1, 300, 'read');
        $id = $this->sendMessage(2, 1);

        [$status, $body] = $this->call('GET', '/api/mayfly-expiries', 2, null, ['filter' => ['messages' => (string) $id]]);
        $this->assertSame(200, $status, json_encode($body) ?: '');
        $this->assertSame((string) $id, $body['data'][0]['id']);
        $this->assertNull($body['data'][0]['attributes']['endsAt']);

        $this->read(3, 1, $id);

        [, $body] = $this->call('GET', '/api/mayfly-expiries', 2, null, ['filter' => ['messages' => (string) $id]]);
        $this->assertStringStartsWith('2026-11-28T12:05:00', $body['data'][0]['attributes']['endsAt']);

        $this->travel(301);

        [, $body] = $this->call('GET', '/api/mayfly-expiries', 2, null, ['filter' => ['messages' => (string) $id]]);
        $this->assertSame([], $body['data']);
    }

    #[Test]
    public function nobody_else_learns_anything(): void
    {
        $this->setTimer(2, 1, 300);
        $id = $this->sendMessage(2, 1);

        [, $body] = $this->call('GET', '/api/mayfly-expiries', 4, null, ['filter' => ['messages' => (string) $id]]);
        $this->assertSame([], $body['data']);

        $response = $this->send($this->request('GET', '/api/mayfly-expiries'));
        $this->assertSame(401, $response->getStatusCode());
    }
}
