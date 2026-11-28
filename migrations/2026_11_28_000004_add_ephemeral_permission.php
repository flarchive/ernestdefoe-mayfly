<?php

use Flarum\Database\Migration;
use Flarum\Group\Group;

return Migration::addPermissions([
    'ernestdefoe-mayfly.setTimer' => Group::MEMBER_ID,
]);
