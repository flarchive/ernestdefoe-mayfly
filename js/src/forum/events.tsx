import app from 'flarum/forum/app';
import Icon from 'flarum/common/components/Icon';
import type Model from 'flarum/common/Model';
import type Mithril from 'mithril';
import { durationLabel, READ } from './timer';

/** "Ana set messages to disappear 1 day after they're read." */
export interface TimerEvent {
  id: string;
  userId: string | null;
  name: string | null;
  seconds: number;
  mode: string;
  /** The conversation's last message when the timer changed; null before the first. */
  afterId: string | null;
}

export function dialogEvents(dialog: Model): TimerEvent[] {
  return dialog.attribute<TimerEvent[] | undefined>('mayflyEvents') || [];
}

export function eventRow(event: TimerEvent): Mithril.Children {
  const user = event.name ?? app.translator.trans('ernestdefoe-mayfly.forum.event.someone', {}, true);
  const text = event.seconds
    ? app.translator.trans(`ernestdefoe-mayfly.forum.event.${event.mode === READ ? 'on_read' : 'on_sent'}`, {
        name: user,
        duration: durationLabel(event.seconds),
      })
    : app.translator.trans('ernestdefoe-mayfly.forum.event.off', { name: user });

  return (
    <div className="Mayfly-event" key={`mayfly-event-${event.id}`}>
      <Icon name="fas fa-hourglass-half" />
      <span>{text}</span>
    </div>
  );
}

/**
 * Where each note goes among the messages on screen: before the first message sent after it (by id), or at the
 * end. A note older than every message shown belongs further back, unless the start of the conversation
 * is on screen; one newer than all of them only goes at the end when the newest messages are shown.
 */
export function placeEvents(
  events: TimerEvent[],
  messages: Model[],
  atStart: boolean,
  atEnd: boolean
): { before: Map<string, TimerEvent[]>; after: TimerEvent[] } {
  const before = new Map<string, TimerEvent[]>();
  const after: TimerEvent[] = [];

  events.forEach((event) => {
    const afterId = Number(event.afterId ?? 0);
    const index = messages.findIndex((message) => Number(message.id()) > afterId);

    if (index === -1) {
      if (atEnd) after.push(event);

      return;
    }

    if (index === 0 && !atStart) return;

    const id = messages[index].id()!;
    before.set(id, [...(before.get(id) || []), event]);
  });

  return { before, after };
}
