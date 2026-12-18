/*
 * Pure timer arithmetic, with no imports, so it can be tested on its own (tests/time.test.mts).
 */

/** The attributes a disappearing message carries. */
export interface TimerAttrs {
  seconds: number | null | undefined;
  endsAt: string | null | undefined;
  maxAt: string | null | undefined;
}

/** When the reader's copy goes; null while it waits to be read (only the safety cap applies then). */
export function deadline(attrs: TimerAttrs): number | null {
  if (!attrs.seconds) return null;

  const ends = attrs.endsAt ? Date.parse(attrs.endsAt) : null;
  const cap = attrs.maxAt ? Date.parse(attrs.maxAt) : null;

  if (ends === null) return null;

  return cap === null ? ends : Math.min(ends, cap);
}

/** Whether the message should be gone now: its countdown, or the safety cap, has passed. */
export function expired(attrs: TimerAttrs, now: number): boolean {
  if (!attrs.seconds) return false;

  const end = deadline(attrs);
  const cap = attrs.maxAt ? Date.parse(attrs.maxAt) : null;

  return (end !== null && end <= now) || (cap !== null && cap <= now);
}

export type Remaining = { unit: 'days' | 'hours' | 'minutes'; count: number } | { unit: 'seconds'; count: number; clock: string };

/** How long is left, the way the clock shows it: whole days, hours or minutes, then "0:42" in the last minute. */
export function remaining(ms: number): Remaining {
  const seconds = Math.max(0, Math.ceil(ms / 1000));

  if (seconds >= 86400) return { unit: 'days', count: Math.floor(seconds / 86400) };
  if (seconds >= 3600) return { unit: 'hours', count: Math.floor(seconds / 3600) };
  // 59 minutes and change rounds up to an hour, never "60m".
  if (seconds > 3540) return { unit: 'hours', count: 1 };
  if (seconds > 60) return { unit: 'minutes', count: Math.ceil(seconds / 60) };

  return { unit: 'seconds', count: seconds, clock: seconds === 60 ? '1:00' : `0:${String(seconds).padStart(2, '0')}` };
}

/**
 * How long until the clock next needs redrawing: every second in the last minute, otherwise when the next
 * message enters its last minute, but never longer than 15 seconds (labels round to the minute).
 */
export function nextTick(deadlines: number[], now: number): number {
  let wait = 15000;

  for (const end of deadlines) {
    const left = end - now;

    if (left <= 61000) return 1000;

    wait = Math.min(wait, left - 60000);
  }

  return Math.max(1000, wait);
}
