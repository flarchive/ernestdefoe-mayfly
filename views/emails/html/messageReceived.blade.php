@php
/**
 * flarum/messages' own email, with one change: a disappearing message is never put in it. Once an email
 * has left the forum it can't be pulled back, so the email only says there is a message to read.
 *
 * @var \Flarum\Messages\Notification\MessageReceivedBlueprint $blueprint
 */
$mayflyTimed = $blueprint->message->getRelationValue('mayflyExpiry') !== null;
$mayflyUrl = $url->to('forum')->route('messages.dialog', ['id' => $blueprint->message->dialog_id, 'near' => $blueprint->message->id]);
$mayflySender = $blueprint->message->user->display_name ?? $translator->trans('core.lib.username.deleted_text');
@endphp

<x-mail::html.notification>
    <x-slot:body>
        @if ($mayflyTimed)
            {!! $formatter->convert($translator->trans('ernestdefoe-mayfly.email.html_body', ['{user_display_name}' => $mayflySender, '{url}' => $mayflyUrl])) !!}
        @else
            {!! $formatter->convert($translator->trans('flarum-messages.email.message_received.html.body', ['{user_display_name}' => $mayflySender, '{url}' => $mayflyUrl])) !!}
        @endif
    </x-slot:body>

    <x-slot:preview>
        @unless ($mayflyTimed)
            {!! method_exists($blueprint->message, 'formatContentFor') ? $blueprint->message->formatContentFor($user) : $blueprint->message->formatContent() !!}
        @endunless
    </x-slot:preview>
</x-mail::html.notification>
