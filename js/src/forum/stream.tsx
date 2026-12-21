import { extendLazy, overrideLazy } from './lazy';
import classList from 'flarum/common/utils/classList';
import type Model from 'flarum/common/Model';
import type Mithril from 'mithril';
import type ItemList from 'flarum/common/utils/ItemList';
import Chip from './components/Chip';
import Loop, { type StreamLike } from './Loop';
import { dialogEvents, eventRow, placeEvents, type TimerEvent } from './events';
import { gone, heights, leaving } from './leaving';

type Stream = StreamLike & {
  mayflyLoop?: Loop;
  mayflyPlaced?: { before: Map<string, TimerEvent[]>; after: TimerEvent[] };
  attrs: StreamLike['attrs'] & { dialog: Model & { messageRelationshipId(name: string): string | undefined }; state: { atNewestEnd(): boolean } };
};

const STREAM = 'ext:flarum/messages/forum/components/MessageStream';
const MESSAGE = 'ext:flarum/messages/forum/components/Message';

/**
 * Core's conversation view, with each disappearing message's clock, the fade-out, and the "Ana set
 * messages to disappear" notes in the stream where they happened.
 */
export default function applyStream() {
  extendLazy(STREAM, 'oncreate', function (this: Stream) {
    this.mayflyLoop = new Loop(this);
    this.mayflyLoop.start();
  });

  extendLazy(STREAM, 'onupdate', function (this: Stream) {
    this.mayflyLoop?.nudge();
  });

  extendLazy(STREAM, 'onremove', function (this: Stream) {
    this.mayflyLoop?.stop();
  });

  overrideLazy(STREAM, 'content', withEventNotes);
  overrideLazy(STREAM, 'messageItem', withFadeAndNotes);

  extendLazy(MESSAGE, 'headerItems', function (this: { attrs: { message: Model } }, items: ItemList<Mithril.Children>) {
    items.add('mayfly', <Chip message={this.attrs.message} />, -10);
  });
}

/** The stream's items, with the timer notes after the newest messages when they belong there. */
function withEventNotes(this: Stream, original: () => Mithril.Children[]) {
  const messages = this.attrs.state
    .getAllItems()
    .filter((message) => !gone.has(message.id()!))
    .sort((a, b) => (a.attribute<number>('number') ?? 0) - (b.attribute<number>('number') ?? 0));
  const first = this.attrs.dialog.messageRelationshipId('firstMessage');

  this.mayflyPlaced = placeEvents(dialogEvents(this.attrs.dialog), messages, !first || messages[0]?.id() === first, this.attrs.state.atNewestEnd());

  const items = original();

  if (this.mayflyPlaced.after.length) {
    // Right after the messages, before anything other extensions add below them (a typing indicator).
    const log = items.findIndex((item) => (item as Mithril.Vnode)?.key === 'log');
    const notes = (
      <div className="MessageStream-item Mayfly-events" key="mayfly-events">
        {this.mayflyPlaced.after.map(eventRow)}
      </div>
    );

    items.splice(log === -1 ? items.length : log + 1, 0, notes);
  }

  return items;
}

/** One message: gone, fading out, or with the timer notes that came just before it. */
function withFadeAndNotes(this: Stream, original: (message: Model) => Mithril.Vnode<any, any>, message: Model) {
  const id = message.id()!;

  // A message that has gone keeps no place in the stream. Core's message list is keyed and Mithril allows no
  // holes in a keyed list, so it leaves an empty fragment under its key rather than null.
  if (gone.has(id)) return m.fragment({ key: id }, []);

  const vnode = original(message);
  const notes = this.mayflyPlaced?.before.get(id);

  if (leaving.has(id)) {
    vnode.attrs.className = classList(vnode.attrs.className, 'Mayfly-leaving');
    vnode.attrs.style = `--mayfly-height: ${heights.get(id) || 0}px`;
  }

  // Core's item holds unkeyed children ([time gap, message]): the notes go in as one unkeyed slot, always
  // there (null without notes), so the message keeps its place and is never remounted.
  if (Array.isArray(vnode.children)) vnode.children.unshift(notes ? <div className="Mayfly-events">{notes.map(eventRow)}</div> : null);

  return vnode;
}
