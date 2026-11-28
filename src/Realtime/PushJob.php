<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Realtime;

use Flarum\Messages\UserDialogState;
use Flarum\Queue\AbstractJob;
use Pusher\Pusher;

/**
 * Sends one event to each conversation's members on their own private channels. The payload carries ids
 * and times only, never a message's text.
 */
class PushJob extends AbstractJob
{
    /** Pusher accepts up to this many channels per trigger. */
    protected const CHANNELS_PER_TRIGGER = 100;

    /**
     * @param array<int, array<string, mixed>> $byDialog dialog id => payload
     */
    public function __construct(
        protected string $event,
        protected array $byDialog
    ) {
        parent::__construct();
    }

    public function handle(Pusher $pusher): void
    {
        $members = UserDialogState::query()
            ->whereIn('dialog_id', array_keys($this->byDialog))
            ->get(['dialog_id', 'user_id'])
            ->groupBy('dialog_id');

        foreach ($this->byDialog as $dialogId => $payload) {
            $channels = $members->get($dialogId, collect())->map(fn (UserDialogState $state) => 'private-user='.$state->user_id)->all();

            foreach (array_chunk($channels, self::CHANNELS_PER_TRIGGER) as $chunk) {
                $pusher->trigger($chunk, $this->event, ['dialogId' => (string) $dialogId] + $payload);
            }
        }
    }
}
