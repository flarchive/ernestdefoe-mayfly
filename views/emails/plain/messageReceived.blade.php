@php
/**
 * flarum/messages' own email, with one change: a disappearing message is never put in it.
 *
 * @var \Flarum\Messages\Notification\MessageReceivedBlueprint $blueprint
 */
$mayflyTimed = $blueprint->message->getRelationValue('mayflyExpiry') !== null;
$mayflyUrl = $url->to('forum')->route('messages.dialog', ['id' => $blueprint->message->dialog_id, 'near' => $blueprint->message->id]);
$mayflySender = $blueprint->message->user->display_name ?? $translator->trans('core.lib.username.deleted_text');
@endphp

<x-mail::plain.notification>
<x-slot:body>
@if ($mayflyTimed)
{!! $translator->trans('ernestdefoe-mayfly.email.plain_body', ['{user_display_name}' => $mayflySender, '{url}' => $mayflyUrl]) !!}
@else
{!! $translator->trans('flarum-messages.email.message_received.plain.body', ['{user_display_name}' => $mayflySender, '{url}' => $mayflyUrl, '{content}' => $blueprint->message->content]) !!}
@endif
</x-slot:body>
</x-mail::plain.notification>
