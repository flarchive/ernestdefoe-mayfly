<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Event;

use ErnestDefoe\Mayfly\Model\TimerEvent;
use Flarum\Messages\Dialog;

class TimerChanged
{
    public function __construct(
        public Dialog $dialog,
        public TimerEvent $event
    ) {
    }
}
