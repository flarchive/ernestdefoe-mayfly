<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Search;

use ErnestDefoe\Mayfly\Api\ExpiryResource;
use Flarum\Search\Database\DatabaseSearchState;
use Flarum\Search\Filter\FilterInterface;
use Flarum\Search\SearchState;

/**
 * `filter[messages]=12,13`: the messages an open conversation shows, no more than a page of them.
 *
 * @implements FilterInterface<DatabaseSearchState>
 */
class MessagesFilter implements FilterInterface
{
    public function getFilterKey(): string
    {
        return 'messages';
    }

    public function filter(SearchState $state, string|array $value, bool $negate): void
    {
        $ids = array_slice(array_map('intval', explode(',', implode(',', (array) $value))), 0, ExpiryResource::MAX_IDS);

        $state->getQuery()->{$negate ? 'whereNotIn' : 'whereIn'}('ephemeral_message_expiry.message_id', $ids);
    }
}
