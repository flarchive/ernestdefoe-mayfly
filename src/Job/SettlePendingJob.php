<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Job;

use ErnestDefoe\Mayfly\Countdown;
use Flarum\Queue\AbstractJob;

class SettlePendingJob extends AbstractJob
{
    public function handle(Countdown $countdown): void
    {
        $countdown->settle();
    }
}
