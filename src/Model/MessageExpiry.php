<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Model;

use Carbon\Carbon;
use ErnestDefoe\Mayfly\Timer;
use Flarum\Database\AbstractModel;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * When a message disappears (`ephemeral_message_expiry`). Only messages sent while a timer was on have one.
 *
 * @property int $message_id
 * @property int $dialog_id
 * @property int|null $author_id
 * @property int $seconds
 * @property string $mode sent|read
 * @property Carbon|null $expires_at
 * @property Carbon $max_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ReadExpiry> $reads
 */
class MessageExpiry extends AbstractModel
{
    protected $table = 'ephemeral_message_expiry';

    protected $primaryKey = 'message_id';

    public $incrementing = false;

    protected $fillable = ['message_id', 'dialog_id', 'author_id', 'seconds', 'mode', 'expires_at', 'max_at'];

    protected $casts = [
        'message_id' => 'integer',
        'dialog_id' => 'integer',
        'author_id' => 'integer',
        'seconds' => 'integer',
        'expires_at' => 'datetime',
        'max_at' => 'datetime',
    ];

    /** @return HasMany<ReadExpiry, $this> */
    public function reads(): HasMany
    {
        return $this->hasMany(ReadExpiry::class, 'message_id', 'message_id');
    }

    /**
     * When this member's copy goes, or null while it waits for them (or, for its author, for everyone) to
     * read it. `$own` is the member's own countdown in "from reading" mode.
     */
    public function endsFor(User $actor, ?ReadExpiry $own): ?Carbon
    {
        if ($this->mode === Timer::READ && $actor->id !== $this->author_id) {
            return $own ? $own->expires_at->min($this->max_at) : null;
        }

        return $this->expires_at?->min($this->max_at);
    }
}
