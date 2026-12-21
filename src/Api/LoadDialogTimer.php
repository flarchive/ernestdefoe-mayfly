<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Api;

use Flarum\Api\Endpoint\Index;
use Flarum\Api\Endpoint\Show;
use Flarum\Api\Endpoint\Update;

class LoadDialogTimer
{
    public function __invoke(Index|Show|Update $endpoint): Index|Show|Update
    {
        // flarum/messages 2.1 loads an included lastMessage itself before serialization, without the
        // visibility scope (LoadNoticeSubjects::forDialogs): a message that has disappeared would come back
        // in the conversation list. Loaded here, it goes through the scope, and that load finds it done.
        return $endpoint->eagerLoad('mayflyTimer')->eagerLoadWhenIncluded(['lastMessage' => ['lastMessage']]);
    }
}
