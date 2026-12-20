<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly;

use Carbon\Carbon;
use ErnestDefoe\Mayfly\Event\CountdownsStarted;
use ErnestDefoe\Mayfly\Model\MessageExpiry;
use ErnestDefoe\Mayfly\Model\ReadExpiry;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * "From reading" mode. Each recipient's copy starts its countdown when their read state first passes the
 * message; the message itself is given its `expires_at` once every recipient still in the conversation
 * has started theirs, and that is when the last of those countdowns runs out.
 */
class Countdown
{
    protected const CHUNK = 500;

    public function __construct(
        protected Dispatcher $events
    ) {
    }

    /** A member has read their conversation up to a message. */
    public function read(int $dialogId, int $userId, int $upToMessageId): void
    {
        $now = Carbon::now();

        MessageExpiry::query()
            ->where('dialog_id', $dialogId)
            ->where('mode', Timer::READ)
            ->whereNull('expires_at')
            ->where('message_id', '<=', $upToMessageId)
            ->where(fn (Builder $query) => $query->whereNull('author_id')->orWhere('author_id', '!=', $userId))
            ->whereNotExists(fn (QueryBuilder $query) => $query->select('ephemeral_reads.message_id')
                ->from('ephemeral_reads')
                ->whereColumn('ephemeral_reads.message_id', 'ephemeral_message_expiry.message_id')
                ->where('ephemeral_reads.user_id', $userId))
            ->select(['message_id', 'seconds'])
            ->chunkById(self::CHUNK, function (Collection $rows) use ($userId, $now) {
                ReadExpiry::query()->insertOrIgnore($rows->map(fn (MessageExpiry $row) => [
                    'message_id' => $row->message_id,
                    'user_id' => $userId,
                    'expires_at' => $now->copy()->addSeconds($row->seconds),
                ])->all());
            }, 'message_id');

        $this->settle($dialogId);
    }

    /**
     * Gives every waiting message whose recipients have all read it its `expires_at`. One conversation
     * after a read; all of them after a member is deleted, since nobody waits for them any more.
     */
    public function settle(?int $dialogId = null): void
    {
        $now = Carbon::now();
        $started = [];

        MessageExpiry::query()
            ->when($dialogId !== null, fn (Builder $query) => $query->where('dialog_id', $dialogId))
            ->where('mode', Timer::READ)
            ->whereNull('expires_at')
            ->whereNotExists(fn (QueryBuilder $query) => $this->recipientStillToRead($query))
            ->select(['message_id', 'dialog_id'])
            ->chunkById(self::CHUNK, function (Collection $rows) use ($now, &$started) {
                // The last countdown of each message: a grouped MAX, which the builder has no helper for.
                $last = ReadExpiry::query()
                    ->whereIn('message_id', $rows->pluck('message_id')->all())
                    ->groupBy('message_id')
                    ->select('message_id')
                    ->selectRaw('MAX(expires_at) as last_at')
                    ->toBase()
                    ->pluck('last_at', 'message_id');

                // Messages read together end together: one update for each moment, not one per message.
                $byMoment = [];

                foreach ($rows as $row) {
                    $at = isset($last[$row->message_id]) ? Carbon::parse((string) $last[$row->message_id]) : $now;
                    $byMoment[$at->toDateTimeString()][] = $row->message_id;
                    $started[$row->dialog_id][$row->message_id] = $at->toIso8601String();
                }

                foreach ($byMoment as $at => $ids) {
                    MessageExpiry::query()->whereIn('message_id', $ids)->update(['expires_at' => $at]);
                }
            }, 'message_id');

        if ($started) {
            $this->events->dispatch(new CountdownsStarted($started));
        }
    }

    /** A member of the conversation, other than the author, who hasn't started their countdown. */
    protected function recipientStillToRead(QueryBuilder $query): void
    {
        $query->select('dialog_user.user_id')
            ->from('dialog_user')
            ->whereColumn('dialog_user.dialog_id', 'ephemeral_message_expiry.dialog_id')
            // From flarum/messages 2.1 a member who left keeps their row, and a row can be for someone who is not a
            // recipient: as core's Dialog::users(), neither is waited for, or the message would never disappear.
            ->whereNull('dialog_user.left_at')
            ->where('dialog_user.is_recipient', true)
            // A deleted member's row goes by cascade, which SQLite may not enforce.
            ->whereExists(fn (QueryBuilder $query) => $query->select('users.id')->from('users')->whereColumn('users.id', 'dialog_user.user_id'))
            ->where(fn (QueryBuilder $query) => $query
                ->whereNull('ephemeral_message_expiry.author_id')
                ->orWhereColumn('dialog_user.user_id', '!=', 'ephemeral_message_expiry.author_id'))
            ->whereNotExists(fn (QueryBuilder $query) => $query->select('ephemeral_reads.message_id')
                ->from('ephemeral_reads')
                ->whereColumn('ephemeral_reads.message_id', 'ephemeral_message_expiry.message_id')
                ->whereColumn('ephemeral_reads.user_id', 'dialog_user.user_id'));
    }
}
