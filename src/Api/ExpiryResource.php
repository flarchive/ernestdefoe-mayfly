<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Api;

use ErnestDefoe\Mayfly\Model\MessageExpiry;
use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\AbstractDatabaseResource;
use Flarum\Api\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * The `mayfly-expiries` type, for forums without flarum/realtime: an open conversation asks about the
 * disappearing messages it shows, `GET /api/mayfly-expiries?filter[messages]=12,13`. A message missing
 * from the answer is gone (it fades out); the others say when the reader's copy goes. Ids and times
 * only, never text, and only for messages the reader can still see (Search\ExpirySearcher).
 *
 * @extends AbstractDatabaseResource<MessageExpiry>
 */
class ExpiryResource extends AbstractDatabaseResource
{
    /** No conversation shows more disappearing messages at once than this. */
    public const MAX_IDS = 100;

    public function type(): string
    {
        return 'mayfly-expiries';
    }

    public function model(): string
    {
        return MessageExpiry::class;
    }

    public function endpoints(): array
    {
        return [
            Endpoint\Index::make()
                ->authenticated()
                ->paginate(self::MAX_IDS, self::MAX_IDS)
                ->eagerLoadWhere('reads', fn (Builder|Relation $query, Context $context) => $query->where('user_id', $context->getActor()->id)),
        ];
    }

    public function fields(): array
    {
        return [
            Schema\DateTime::make('endsAt')
                ->nullable()
                ->get(fn (MessageExpiry $expiry, Context $context) => $expiry->endsFor($context->getActor(), $expiry->reads->firstWhere('user_id', $context->getActor()->id))),
        ];
    }
}
