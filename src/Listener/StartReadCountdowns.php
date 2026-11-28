<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Listener;

use ErnestDefoe\Mayfly\Countdown;
use Flarum\Messages\Dialog\Event\UserRead;

class StartReadCountdowns
{
    public function __construct(
        protected Countdown $countdown
    ) {
    }

    public function handle(UserRead $event): void
    {
        $state = $event->state;

        $this->countdown->read($state->dialog_id, $state->user_id, (int) $state->last_read_message_id);
    }
}
