<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Event;

/**
 * Messages about to be deleted because their time ran out. Fired before the delete, inside no
 * transaction: anything that keeps its own copy of a message (a translation, a search index, a log)
 * deletes it here. Listeners must not throw for a message they hold nothing of.
 */
class MessagesExpiring
{
    /**
     * @param int[] $messageIds
     */
    public function __construct(
        public array $messageIds
    ) {
    }
}
