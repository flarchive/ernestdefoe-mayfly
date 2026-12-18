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

        $email = $container->make(Factory::class)->make("flarum-messages::emails.$view.messageReceived", [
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

        // Flarum 2.1 holds every translation parameter out of a mail view as a marker and puts it back when the
        // mail is sent (Flarum\Mail\MutateEmail); do the same here. Flarum 2.0 has no markers.
        $safe = 'Flarum\\Mail\\SafeSubstitution';

        return class_exists($safe) ? $safe::restore($email, escape: $view === 'html') : $email;
    }

    /**
     * The body the view should print, from the translator rather than a literal key: Flarum 2.0's test forum leaves
     * the key untranslated, while 2.1 falls back to the default language and prints the English sentence.
     */
    protected function body(int $messageId, string $key, string $view, array $extra = []): string
    {
        $container = $this->app()->getContainer();
        $message = DialogMessage::query()->findOrFail($messageId);
        $translator = $container->make(TranslatorInterface::class);
        $formatter = $container->make(Formatter::class);

        // Flarum 2.1 keeps translation parameters out of the parser in mail views, so an email is built with its
        // mail translator and formatter (as core's mail view composer does). Flarum 2.0 has neither.
        $mailTranslator = 'Flarum\\Mail\\MailTranslator';
        $mailFormatter = 'Flarum\\Mail\\MailFormatter';
        $marked = $view === 'html' && class_exists($mailTranslator);

        $text = ($marked ? new $mailTranslator($translator) : $translator)->trans($key, [
            '{user_display_name}' => $message->user->display_name,
            '{url}' => $container->make(UrlGenerator::class)->to('forum')->route('messages.dialog', ['id' => $message->dialog_id, 'near' => $message->id]),
        ] + $extra);

        return $view === 'html' ? ($marked ? new $mailFormatter($formatter) : $formatter)->convert($text) : $text;
    }

    #[Test]
    public function a_disappearing_message_is_left_out_of_the_email(): void
    {
        $this->setTimer(2, 1, 300);
        $id = $this->sendMessage(2, 1, 'Top secret plans');

        foreach (['plain', 'html'] as $view) {
            $email = $this->render($id, $view);

            $this->assertStringNotContainsString('Top secret plans', $email, $view);
            $this->assertStringContainsString($this->body($id, "ernestdefoe-mayfly.email.{$view}_body", $view), $email, $view);
            $this->assertStringNotContainsString($this->body($id, "flarum-messages.email.message_received.$view.body", $view, ['{content}' => 'Top secret plans']), $email, $view);
        }
    }

    #[Test]
    public function any_other_message_is_in_it_as_before(): void
    {
        $id = $this->sendMessage(2, 1, 'Ordinary news');

        $this->assertStringContainsString($this->body($id, 'flarum-messages.email.message_received.plain.body', 'plain', ['{content}' => 'Ordinary news']), $this->render($id, 'plain'));
        $this->assertStringContainsString('Ordinary news', $this->render($id, 'html'));
    }
}
