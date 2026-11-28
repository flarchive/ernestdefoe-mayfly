<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly;

use Carbon\Carbon;
use ErnestDefoe\Mayfly\Event\MessagesExpired;
use ErnestDefoe\Mayfly\Event\MessagesExpiring;
use ErnestDefoe\Mayfly\Model\MessageExpiry;
use ErnestDefoe\Mayfly\Model\ReadExpiry;
use Flarum\Messages\DialogMessage;
use Flarum\Notification\Notification;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Builder;

/**
 * Deletes messages whose time has run out, in batches, from the scheduled command only: never while a
 * page is being served. Their notifications go with them, and so does every copy another extension
 * keeps (MessagesExpiring); mentions, reactions and our own rows go by the database's cascades.
 * The conversation stays, with its pointers moved to what is left.
 */
class Purge
{
    public const BATCH = 500;

    public function __construct(
        protected Dispatcher $events,
        protected Pointers $pointers
    ) {
    }

    /** @return int how many messages were deleted */
    public function run(int $maxBatches = 20): int
    {
        $deleted = 0;

        for ($batch = 0; $batch < $maxBatches; $batch++) {
            $now = Carbon::now();

            $rows = MessageExpiry::query()
                ->where(fn (Builder $query) => $query->where('expires_at', '<=', $now)->orWhere('max_at', '<=', $now))
                ->orderBy('message_id')
                ->limit(self::BATCH)
                ->get(['message_id', 'dialog_id']);

            if ($rows->isEmpty()) {
                break;
            }

            $ids = $rows->pluck('message_id')->all();
            $byDialog = $rows->groupBy('dialog_id')->map(fn ($group) => $group->pluck('message_id')->all())->all();

            $this->events->dispatch(new MessagesExpiring($ids));

            DialogMessage::query()->getConnection()->transaction(function () use ($ids, $byDialog) {
                Notification::query()->whereSubjectModel(DialogMessage::class)->whereIn('subject_id', $ids)->delete();

                // A query delete, not a model one: core's model hook deletes a conversation once its last
                // message goes, and these conversations stay.
                DialogMessage::query()->whereIn('id', $ids)->delete();

                // The cascades do this on MySQL and PostgreSQL; SQLite may not enforce them.
                ReadExpiry::query()->whereIn('message_id', $ids)->delete();
                MessageExpiry::query()->whereIn('message_id', $ids)->delete();

                $this->pointers->repair(array_keys($byDialog));
            });

            $this->events->dispatch(new MessagesExpired($byDialog));

            $deleted += count($ids);

            if (count($ids) < self::BATCH) {
                break;
            }
        }

        return $deleted;
    }
}
