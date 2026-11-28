<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Listener;

use ErnestDefoe\Mayfly\Job\SettlePendingJob;
use Flarum\User\Event\Deleted;
use Illuminate\Contracts\Queue\Queue;

/**
 * A deleted member is no longer waited for: messages they never read can start their countdowns once
 * everyone left in the conversation has.
 */
class SettleAfterUserDeleted
{
    public function __construct(
        protected Queue $queue
    ) {
    }

    public function handle(Deleted $event): void
    {
        $this->queue->push(new SettlePendingJob());
    }
}
