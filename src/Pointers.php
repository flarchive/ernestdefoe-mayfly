<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly;

use Flarum\Messages\Dialog;
use Flarum\Messages\DialogMessage;
use Illuminate\Database\Query\Expression;

/**
 * Points conversations at the first and last of the messages they still hold, so the conversation list
 * never shows a message that is gone. A conversation with nothing left keeps its place in the list
 * (`last_message_at`) and shows "No messages". One query to find the ends, one for the last messages'
 * authors, one update for all the conversations.
 */
class Pointers
{
    /** @param int[] $dialogIds */
    public function repair(array $dialogIds): void
    {
        if (! $dialogIds) {
            return;
        }

        // Both ends of each conversation in one grouped query: the builder has no helper for MIN and MAX per group.
        $ends = DialogMessage::query()
            ->whereIn('dialog_id', $dialogIds)
            ->groupBy('dialog_id')
            ->select('dialog_id')
            ->selectRaw('MIN(id) as first_id, MAX(id) as last_id')
            ->toBase()
            ->get()
            ->keyBy('dialog_id');

        $last = DialogMessage::query()
            ->whereIn('id', $ends->pluck('last_id')->all())
            ->get(['id', 'user_id', 'created_at'])
            ->keyBy('id');

        $first = $lastId = $lastAt = $lastUser = [];

        foreach ($dialogIds as $dialogId) {
            $end = $ends->get($dialogId);
            $message = $end ? $last->get((int) $end->last_id) : null;

            $first[$dialogId] = $end ? (int) $end->first_id : null;
            $lastId[$dialogId] = $message?->id;
            $lastUser[$dialogId] = $message?->user_id;
            $lastAt[$dialogId] = $message?->created_at?->toDateTimeString();
        }

        $update = [
            'first_message_id' => $this->case($first, 'first_message_id'),
            'last_message_id' => $this->case($lastId, 'last_message_id'),
            'last_message_user_id' => $this->case($lastUser, 'last_message_user_id'),
        ];

        // Emptied, a conversation keeps the time of its last message.
        if ($kept = array_filter($lastAt)) {
            $update['last_message_at'] = $this->case($kept, 'last_message_at');
        }

        Dialog::query()->whereIn('id', $dialogIds)->update($update);
    }

    /**
     * A CASE over the conversation id. Every value is an integer or a time this class formatted itself,
     * checked again here, so nothing from outside is ever spliced in. The ELSE names the column itself: it
     * never applies (every id is listed) but gives the CASE the column's type, which PostgreSQL needs when
     * every branch is NULL.
     *
     * @param array<int, int|string|null> $values
     */
    protected function case(array $values, string $column): Expression
    {
        $grammar = Dialog::query()->getQuery()->getGrammar();
        $sql = 'CASE '.$grammar->wrap('id');

        foreach ($values as $id => $value) {
            $sql .= ' WHEN '.((int) $id).' THEN '.match (true) {
                $value === null => 'NULL',
                is_int($value) => (string) $value,
                (bool) preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value) => "'".$value."'",
                default => throw new \InvalidArgumentException('Not a time: '.$value),
            };
        }

        return new Expression($sql.' ELSE '.$grammar->wrap($column).' END');
    }
}
