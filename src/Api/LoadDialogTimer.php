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
        return $endpoint->eagerLoad('mayflyTimer');
    }
}
