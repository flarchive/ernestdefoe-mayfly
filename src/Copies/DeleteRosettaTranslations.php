<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Copies;

use ErnestDefoe\Mayfly\Event\MessagesExpiring;
use Illuminate\Database\ConnectionInterface;

/**
 * Rosetta keeps a translation of a message it has translated (type "message"). Registered only while
 * Rosetta is enabled. Its table, not a model: Rosetta has none, and this extension doesn't require it.
 */
class DeleteRosettaTranslations
{
    public function __construct(
        protected ConnectionInterface $db
    ) {
    }

    public function handle(MessagesExpiring $event): void
    {
        $this->db->table('rosetta_translations')->where('type', 'message')->whereIn('item_id', $event->messageIds)->delete();
    }
}
