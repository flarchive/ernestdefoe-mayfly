import { reducedMotion } from './timer';

/** How long the fade-and-shrink takes; less/forum.less has the same. */
export const FADE_MS = 700;

/** Messages fading out right now, and those gone from this page. By message id. */
export const leaving = new Set<string>();
export const gone = new Set<string>();

/** Each fading message's height as it started, so it shrinks from exactly that. */
export const heights = new Map<string, number>();

/** Takes a message out of the conversation on this screen: faded and shrunk, or at once without motion. */
export function leave(id: string): void {
  if (gone.has(id) || leaving.has(id)) return;

  if (reducedMotion()) {
    gone.add(id);
    m.redraw();

    return;
  }

  heights.set(id, document.querySelector<HTMLElement>(`.MessageStream-item[data-id="${id}"]`)?.offsetHeight ?? 0);
  leaving.add(id);
  m.redraw();

  window.setTimeout(() => {
    leaving.delete(id);
    heights.delete(id);
    gone.add(id);
    m.redraw();
  }, FADE_MS);
}
