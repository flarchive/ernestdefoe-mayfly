<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Event;

/**
 * Messages in "from reading" mode that everyone has now read: they go at the time given.
 */
class CountdownsStarted
{
    /**
     * @param array<int, array<int, string>> $expiries dialog id => [message id => ISO 8601 time]
     */
    public function __construct(
        public array $expiries
    ) {
    }
}
