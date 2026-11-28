<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Access;

use Carbon\Carbon;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * A message is gone the moment its time runs out, for everyone, even before the scheduled delete has
 * reached it; in "from reading" mode, a recipient's copy goes when their own countdown runs out.
 */
class HideExpiredMessages
{
    public function __invoke(User $actor, Builder $query): void
    {
        $now = Carbon::now();

        $query->whereNotExists(fn (QueryBuilder $query) => $query->select('ephemeral_message_expiry.message_id')
            ->from('ephemeral_message_expiry')
            ->whereColumn('ephemeral_message_expiry.message_id', 'dialog_messages.id')
            ->where(fn (QueryBuilder $query) => $query
                ->where('ephemeral_message_expiry.expires_at', '<=', $now)
                ->orWhere('ephemeral_message_expiry.max_at', '<=', $now)));

        if ($actor->isGuest()) {
            return;
        }

        $query->whereNotExists(fn (QueryBuilder $query) => $query->select('ephemeral_reads.message_id')
            ->from('ephemeral_reads')
            ->whereColumn('ephemeral_reads.message_id', 'dialog_messages.id')
            ->where('ephemeral_reads.user_id', $actor->id)
            ->where('ephemeral_reads.expires_at', '<=', $now));
    }
}
