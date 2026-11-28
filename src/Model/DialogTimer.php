<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Model;

use Carbon\Carbon;
use Flarum\Database\AbstractModel;

/**
 * A conversation's timer (`ephemeral_dialogs`).
 *
 * @property int $dialog_id
 * @property int $seconds
 * @property string $mode sent|read
 * @property int|null $set_by_user_id
 * @property Carbon $set_at
 */
class DialogTimer extends AbstractModel
{
    protected $table = 'ephemeral_dialogs';

    protected $primaryKey = 'dialog_id';

    public $incrementing = false;

    protected $fillable = ['dialog_id', 'seconds', 'mode', 'set_by_user_id', 'set_at'];

    protected $casts = [
        'dialog_id' => 'integer',
        'seconds' => 'integer',
        'set_by_user_id' => 'integer',
        'set_at' => 'datetime',
    ];
}
