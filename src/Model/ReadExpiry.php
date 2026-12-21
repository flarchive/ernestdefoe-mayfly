<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Model;

use Carbon\Carbon;
use Flarum\Database\AbstractModel;

/**
 * One recipient's countdown in "from reading" mode (`ephemeral_reads`). Written and read through the query
 * builder only: the key is the pair (message_id, user_id), which Eloquent can't save by.
 *
 * @property int $message_id
 * @property int $user_id
 * @property Carbon $expires_at
 */
class ReadExpiry extends AbstractModel
{
    protected $table = 'ephemeral_reads';

    protected $primaryKey = 'message_id';

    public $incrementing = false;

    protected $fillable = ['message_id', 'user_id', 'expires_at'];

    protected $casts = [
        'message_id' => 'integer',
        'user_id' => 'integer',
        'expires_at' => 'datetime',
    ];
}
