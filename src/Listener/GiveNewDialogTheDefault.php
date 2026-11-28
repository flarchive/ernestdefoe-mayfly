<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Listener;

use Carbon\Carbon;
use ErnestDefoe\Mayfly\Model\DialogTimer;
use ErnestDefoe\Mayfly\Timer;
use Flarum\Messages\Dialog;

/**
 * A conversation starts with the admin's default timer. It is written down then, so a later change to
 * the default leaves conversations that already exist as they were.
 */
class GiveNewDialogTheDefault
{
    public function __construct(
        protected Timer $timer
    ) {
    }

    public function handle(Dialog $dialog): void
    {
        if (! $this->timer->enabled() || ! ($default = $this->timer->defaultTimer())) {
            return;
        }

        DialogTimer::query()->insertOrIgnore([
            'dialog_id' => $dialog->id,
            'seconds' => $default[0],
            'mode' => $default[1],
            'set_by_user_id' => null,
            'set_at' => Carbon::now(),
        ]);
    }
}
