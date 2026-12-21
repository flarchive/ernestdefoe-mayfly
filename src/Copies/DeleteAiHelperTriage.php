<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Copies;

use ErnestDefoe\Mayfly\Event\MessagesExpiring;
use Illuminate\Database\ConnectionInterface;

/**
 * AI Helper logs a bug or suggestion an admin sends its bot in a message, with a title and summary taken
 * from the text (source "dm", the message id in `post_id`). Registered only while AI Helper is enabled.
 * Its table, not its model: this extension doesn't require AI Helper.
 */
class DeleteAiHelperTriage
{
    public function __construct(
        protected ConnectionInterface $db
    ) {
    }

    public function handle(MessagesExpiring $event): void
    {
        $this->db->table('ai_helper_triage')->where('source', 'dm')->whereIn('post_id', $event->messageIds)->delete();
    }
}
