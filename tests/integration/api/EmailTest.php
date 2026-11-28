<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Tests\integration\api;

use ErnestDefoe\Mayfly\Tests\integration\MayflyTestCase;
use Flarum\Formatter\Formatter;
use Flarum\Http\UrlGenerator;
use Flarum\Locale\TranslatorInterface;
use Flarum\Messages\DialogMessage;
use Flarum\Messages\Notification\MessageReceivedBlueprint;
use Illuminate\Contracts\View\Factory;
use PHPUnit\Framework\Attributes\Test;

class EmailTest extends MayflyTestCase
{
    protected function render(int $messageId, string $view): string
    {
        $container = $this->app()->getContainer();

        return $container->make(Factory::class)->make("flarum-messages::emails.$view.messageReceived", [
            'blueprint' => new MessageReceivedBlueprint(DialogMessage::query()->findOrFail($messageId)),
            'url' => $container->make(UrlGenerator::class),
            'translator' => $container->make(TranslatorInterface::class),
            'formatter' => $container->make(Formatter::class),
            'user' => $container->make(\Flarum\User\User::class)->newQuery()->find(3),
            'settings' => $container->make(\Flarum\Settings\SettingsRepositoryInterface::class),
            'forumStyle' => [],
            'unsubscribeLink' => '',
            'settingsLink' => '',
            'type' => 'messageReceived',
        ])->render();
    }

    #[Test]
    public function a_disappearing_message_is_left_out_of_the_email(): void
    {
        $this->setTimer(2, 1, 300);
        $id = $this->sendMessage(2, 1, 'Top secret plans');

        // The test forum has no language pack, so translations show as their keys.
        foreach (['plain', 'html'] as $view) {
            $email = $this->render($id, $view);

            $this->assertStringNotContainsString('Top secret plans', $email, $view);
            $this->assertStringContainsString("ernestdefoe-mayfly.email.{$view}_body", $email, $view);
            $this->assertStringNotContainsString('flarum-messages.email.message_received', $email, $view);
        }
    }

    #[Test]
    public function any_other_message_is_in_it_as_before(): void
    {
        $id = $this->sendMessage(2, 1, 'Ordinary news');

        $this->assertStringContainsString('flarum-messages.email.message_received.plain.body', $this->render($id, 'plain'));
        $this->assertStringContainsString('Ordinary news', $this->render($id, 'html'));
    }
}
