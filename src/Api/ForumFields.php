<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Api;

use ErnestDefoe\Mayfly\Timer;
use Flarum\Api\Schema;

/** The timers members may choose, for the timer dialog. */
class ForumFields
{
    public function __construct(
        protected Timer $timer
    ) {
    }

    /** @return array<int, Schema\Attribute> */
    public function __invoke(): array
    {
        return [
            Schema\Boolean::make('mayflyEnabled')
                ->get(fn () => $this->timer->enabled()),
            Schema\Arr::make('mayflyOptions')
                ->get(fn () => $this->timer->options()),
            Schema\Boolean::make('mayflyReadMode')
                ->get(fn () => $this->timer->readModeAllowed()),
        ];
    }
}
