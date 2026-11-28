<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly;

use Carbon\Carbon;
use ErnestDefoe\Mayfly\Model\TimerEvent;
use Flarum\Http\RequestUtil;
use Illuminate\Support\Arr;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Every timer change is announced in the conversation and pushed to its members, so one member can make
 * no more than one every few seconds, as core's own throttle does for messages.
 */
class TimerThrottler
{
    public const SECONDS = 10;

    public function __invoke(ServerRequestInterface $request): ?bool
    {
        if ($request->getAttribute('routeName') !== 'dialogs.update'
            || ! Arr::has((array) $request->getParsedBody(), 'data.attributes.mayflyTimer')) {
            return null;
        }

        $actor = RequestUtil::getActor($request);

        if ($actor->can('dialog.sendMessageWithoutThrottle')) {
            return null;
        }

        return TimerEvent::query()
            ->where('user_id', $actor->id)
            ->where('created_at', '>=', Carbon::now()->subSeconds(self::SECONDS))
            ->exists() ?: null;
    }
}
