<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Search;

use ErnestDefoe\Mayfly\Model\MessageExpiry;
use Flarum\Messages\DialogMessage;
use Flarum\Search\Database\AbstractSearcher;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;

/** Timers of the messages the reader can still see; an expired message has none. */
class ExpirySearcher extends AbstractSearcher
{
    /** @return Builder<MessageExpiry> */
    public function getQuery(User $actor): Builder
    {
        return MessageExpiry::query()
            ->select('ephemeral_message_expiry.*')
            ->whereIn('ephemeral_message_expiry.message_id', DialogMessage::whereVisibleTo($actor)->select('dialog_messages.id'));
    }
}
