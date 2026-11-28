<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly;

use ErnestDefoe\Mayfly\Model\DialogTimer;
use Flarum\Settings\SettingsRepositoryInterface;

/**
 * The rules for timers, read from the admin's settings: which timers members may choose, the safety cap,
 * whether "from reading" is allowed, the default for new conversations and a forced timer.
 */
class Timer
{
    public const SENT = 'sent';

    public const READ = 'read';

    /** Off is 0. These are the choices members get, up to the admin's maximum. */
    public const OPTIONS = [300, 3600, 86400, 604800, 2419200];

    public function __construct(
        protected SettingsRepositoryInterface $settings
    ) {
    }

    public function enabled(): bool
    {
        return (bool) $this->settings->get('ernestdefoe-mayfly.enabled');
    }

    /** The longest timer members may choose, which is also the safety cap for unread messages. */
    public function maximum(): int
    {
        $max = (int) $this->settings->get('ernestdefoe-mayfly.max_seconds');

        return in_array($max, self::OPTIONS, true) ? $max : self::OPTIONS[count(self::OPTIONS) - 1];
    }

    /** @return int[] */
    public function options(): array
    {
        $max = $this->maximum();

        return array_values(array_filter(self::OPTIONS, fn (int $seconds) => $seconds <= $max));
    }

    public function readModeAllowed(): bool
    {
        return (bool) $this->settings->get('ernestdefoe-mayfly.read_mode');
    }

    /** @return array{0: int, 1: string}|null */
    public function forced(): ?array
    {
        return $this->pick((int) $this->settings->get('ernestdefoe-mayfly.forced_seconds'), (string) $this->settings->get('ernestdefoe-mayfly.forced_mode'));
    }

    /** @return array{0: int, 1: string}|null */
    public function defaultTimer(): ?array
    {
        return $this->pick((int) $this->settings->get('ernestdefoe-mayfly.default_seconds'), (string) $this->settings->get('ernestdefoe-mayfly.default_mode'));
    }

    /**
     * The timer a message sent in this conversation now gets, or null for none.
     *
     * @return array{0: int, 1: string}|null
     */
    public function forDialog(?DialogTimer $row): ?array
    {
        if (! $this->enabled()) {
            return null;
        }

        return $this->forced() ?? ($row ? $this->pick($row->seconds, $row->mode) : null);
    }

    /**
     * A timer within today's rules: never longer than the maximum, and counted from sending when the
     * admin has since turned "from reading" off.
     *
     * @return array{0: int, 1: string}|null
     */
    public function pick(int $seconds, string $mode): ?array
    {
        if ($seconds <= 0) {
            return null;
        }

        return [min($seconds, $this->maximum()), $mode === self::READ && $this->readModeAllowed() ? self::READ : self::SENT];
    }
}
