<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Api;

use Flarum\Api\Context;
use Flarum\Api\Endpoint\Index;
use Flarum\Api\Endpoint\Show;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

/** Messages are listed with their timers and the reader's own countdowns, two queries in all. */
class LoadMessageExpiry
{
    public function __invoke(Index|Show $endpoint): Index|Show
    {
        return $endpoint
            ->eagerLoad('mayflyExpiry')
            ->eagerLoadWhere('mayflyReads', fn (Builder|Relation $query, Context $context) => $query->where('user_id', $context->getActor()->id));
    }
}
