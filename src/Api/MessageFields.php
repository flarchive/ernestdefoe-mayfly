<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Api;

use ErnestDefoe\Mayfly\Model\MessageExpiry;
use ErnestDefoe\Mayfly\Model\ReadExpiry;
use Flarum\Api\Context;
use Flarum\Api\Schema;
use Flarum\Messages\DialogMessage;

/**
 * A disappearing message's timer, for the reader: `mayflyEndsAt` is when their own copy goes (null while it
 * waits to be read), `mayflyMaxAt` the safety cap. Read from relations the endpoints eager load.
 */
class MessageFields
{
    /** @return array<int, Schema\Attribute> */
    public function __invoke(): array
    {
        return [
            Schema\Integer::make('mayflySeconds')
                ->nullable()
                ->get(fn (DialogMessage $message) => $this->expiry($message)?->seconds),
            Schema\Str::make('mayflyMode')
                ->nullable()
                ->get(fn (DialogMessage $message) => $this->expiry($message)?->mode),
            Schema\DateTime::make('mayflyEndsAt')
                ->nullable()
                ->get(function (DialogMessage $message, Context $context) {
                    $actor = $context->getActor();
                    /** @var \Illuminate\Database\Eloquent\Collection<int, ReadExpiry> $reads */
                    $reads = $message->getRelationValue('mayflyReads');

                    return $this->expiry($message)?->endsFor($actor, $reads->firstWhere('user_id', $actor->id));
                }),
            Schema\DateTime::make('mayflyMaxAt')
                ->nullable()
                ->get(fn (DialogMessage $message) => $this->expiry($message)?->max_at),
        ];
    }

    protected function expiry(DialogMessage $message): ?MessageExpiry
    {
        return $message->getRelationValue('mayflyExpiry');
    }
}
