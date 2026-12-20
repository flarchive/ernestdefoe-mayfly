import app from 'flarum/forum/app';
import type Model from 'flarum/common/Model';
import type { TimerAttrs } from './time';

export const SENT = 'sent';
export const READ = 'read';

/** The timer attributes of a message, as the API gives them to this reader. */
export function timerAttrs(message: Model): TimerAttrs {
  return {
    seconds: message.attribute<number | null>('mayflySeconds'),
    endsAt: message.attribute<string | null>('mayflyEndsAt'),
    maxAt: message.attribute<string | null>('mayflyMaxAt'),
  };
}

export function isTimed(message: Model): boolean {
  return !!message.attribute<number | null>('mayflySeconds');
}

/** "1 day", "5 minutes". */
export function durationLabel(seconds: number) {
  return app.translator.trans(`ernestdefoe-mayfly.lib.duration.${seconds}`);
}

/** A member who has turned animation off sees a message go at once, without the fade. */
export function reducedMotion(): boolean {
  return typeof window.matchMedia === 'function' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}
