<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Listener;

use Carbon\Carbon;
use ErnestDefoe\Mayfly\Model\DialogTimer;
use ErnestDefoe\Mayfly\Model\MessageExpiry;
use ErnestDefoe\Mayfly\Timer;
use Flarum\Messages\DialogMessage;

/**
 * A message sent while its conversation has a timer gets an expiry row, as it is saved: before core's
 * Created event, so every listener of that event (notification emails, push, other extensions) can
 * already tell it is a disappearing message. Messages sent before the timer was on never get one, so
 * nothing is ever deleted retroactively.
 */
class StampNewMessage
{
    public function __construct(
        protected Timer $timer
    ) {
    }

    public function handle(DialogMessage $message): void
    {
        $timer = $this->timer->forDialog(DialogTimer::query()->find($message->dialog_id));

        if (! $timer) {
            return;
        }

        [$seconds, $mode] = $timer;
        $now = Carbon::now();
        $sent = $mode === Timer::SENT;

        MessageExpiry::query()->insert([
            'message_id' => $message->id,
            'dialog_id' => $message->dialog_id,
            'author_id' => $message->user_id,
            'seconds' => $seconds,
            'mode' => $mode,
            'expires_at' => $sent ? $now->copy()->addSeconds($seconds) : null,
            // Unread, it still goes once the admin's maximum has passed.
            'max_at' => $now->copy()->addSeconds($sent ? $seconds : max($seconds, $this->timer->maximum())),
        ]);
    }
}
