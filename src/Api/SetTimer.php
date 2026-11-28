<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Api;

use Carbon\Carbon;
use ErnestDefoe\Mayfly\Event\TimerChanged;
use ErnestDefoe\Mayfly\Model\DialogTimer;
use ErnestDefoe\Mayfly\Model\TimerEvent;
use ErnestDefoe\Mayfly\Timer;
use Flarum\Foundation\ValidationException;
use Flarum\Locale\TranslatorInterface;
use Flarum\Messages\Access\MessagingPermission;
use Flarum\Messages\Dialog;
use Flarum\User\Exception\PermissionDeniedException;
use Flarum\User\User;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Either member changes the conversation's timer: `{"seconds": 86400, "mode": "read"}`, 0 for off. It is
 * saved with the conversation and announced in it; messages already sent keep the timer they had.
 */
class SetTimer
{
    public function __construct(
        protected Timer $timer,
        protected Dispatcher $events,
        protected TranslatorInterface $translator
    ) {
    }

    public function allowed(User $actor): bool
    {
        return $this->timer->enabled()
            && $this->timer->forced() === null
            && $actor->hasPermission('ernestdefoe-mayfly.setTimer');
    }

    public function __invoke(Dialog $dialog, mixed $value, User $actor): void
    {
        if (! $this->allowed($actor)) {
            throw new ValidationException(['mayflyTimer' => $this->translator->trans('ernestdefoe-mayfly.api.not_allowed_message')]);
        }

        // A change is announced in the conversation, so only a member who may still write in it can make one.
        if (! MessagingPermission::canSendIn($actor, $dialog)) {
            throw new PermissionDeniedException();
        }

        $seconds = is_array($value) ? (int) ($value['seconds'] ?? -1) : -1;
        $mode = is_array($value) ? (string) ($value['mode'] ?? Timer::SENT) : '';

        if (($seconds !== 0 && ! in_array($seconds, $this->timer->options(), true))
            || ! in_array($mode, [Timer::SENT, Timer::READ], true)
            || ($mode === Timer::READ && ! $this->timer->readModeAllowed())) {
            throw new ValidationException(['mayflyTimer' => $this->translator->trans('ernestdefoe-mayfly.api.invalid_timer_message')]);
        }

        if ($seconds === 0) {
            $mode = Timer::SENT;
        }

        $dialog->afterSave(fn (Dialog $dialog) => $this->save($dialog, $seconds, $mode, $actor));
    }

    protected function save(Dialog $dialog, int $seconds, string $mode, User $actor): void
    {
        $current = DialogTimer::query()->find($dialog->id);

        if (($current->seconds ?? 0) === $seconds && ($seconds === 0 || $current?->mode === $mode)) {
            return;
        }

        $now = Carbon::now();

        if ($seconds === 0) {
            $current?->delete();
        } else {
            DialogTimer::query()->updateOrCreate(['dialog_id' => $dialog->id], [
                'seconds' => $seconds,
                'mode' => $mode,
                'set_by_user_id' => $actor->id,
                'set_at' => $now,
            ]);
        }

        $event = TimerEvent::query()->create([
            'dialog_id' => $dialog->id,
            'user_id' => $actor->id,
            'seconds' => $seconds,
            'mode' => $mode,
            'after_message_id' => $dialog->last_message_id,
            'created_at' => $now,
        ]);

        // The response carries the conversation as it is now.
        $dialog->unsetRelation('mayflyTimer');

        $this->events->dispatch(new TimerChanged($dialog, $event));
    }
}
