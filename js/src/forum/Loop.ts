import app from 'flarum/forum/app';
import type Model from 'flarum/common/Model';
import type Expiry from './models/Expiry';
import { deadline, expired, nextTick } from './time';
import { READ, isTimed, timerAttrs } from './timer';
import { gone, leave, leaving } from './leaving';

/** How often a conversation without flarum/realtime asks whether its disappearing messages are still there. */
const POLL_MS = 30000;

/** The parts of core's MessageStream the loop uses. */
export interface StreamLike {
  attrs: { dialog: Model & { lastReadMessageId(): number | undefined }; state: { getAllItems(): Model[] } };
}

type Channel = { bind(event: string, fn: (data: any) => void): void; unbind(event: string, fn: (data: any) => void): void };

/**
 * Keeps an open conversation's disappearing messages in step: the clocks redraw (every second only in a
 * message's last minute), a message whose time is up fades out, and news from elsewhere (realtime events,
 * or a check every 30 seconds without flarum/realtime) is taken in.
 */
export default class Loop {
  protected timer: number | null = null;
  protected lastPoll = Date.now();
  protected channel: Channel | null = null;
  protected handlers: Record<string, (data: any) => void> = {};
  /** The timed messages the last tick saw, so a change (first load, more loaded, one arriving) ticks at once. */
  protected seen = '';

  constructor(protected stream: StreamLike) {}

  start(): void {
    this.channel = (app as unknown as { websocket_channels?: { user?: Channel | null } }).websocket_channels?.user ?? null;

    if (this.channel) {
      this.handlers = {
        mayflyRemoved: (data: { dialogId: string; ids: string[] }) => {
          if (this.ours(data)) data.ids.forEach((id) => leave(id));
        },
        mayflyExpiry: (data: { dialogId: string; expiries: Record<string, string> }) => {
          if (this.ours(data)) this.started(data.expiries);
        },
        mayflyTimer: (data: { dialogId: string }) => {
          if (this.ours(data)) this.reloadDialog();
        },
      };

      Object.entries(this.handlers).forEach(([event, fn]) => this.channel!.bind(event, fn));
    }

    // The conversation may have come from the list, which doesn't carry the timer notes.
    if (this.stream.attrs.dialog.attribute('mayflyEvents') === undefined) this.reloadDialog();

    this.tick();
  }

  stop(): void {
    if (this.timer) window.clearTimeout(this.timer);
    this.timer = null;

    if (this.channel) Object.entries(this.handlers).forEach(([event, fn]) => this.channel!.unbind(event, fn));
    this.channel = null;
  }

  /** After each redraw of the stream: tick now if its disappearing messages have changed. */
  nudge(): void {
    if (this.timer === null || this.key(this.timed()) === this.seen) return;

    window.clearTimeout(this.timer);
    this.tick();
  }

  protected key(messages: Model[]): string {
    return messages.map((message) => `${message.id()}:${message.attribute('mayflyEndsAt') ?? ''}`).join(',');
  }

  protected ours(data: { dialogId: string }): boolean {
    return String(data.dialogId) === this.stream.attrs.dialog.id();
  }

  protected timed(): Model[] {
    return this.stream.attrs.state.getAllItems().filter((message) => isTimed(message) && !gone.has(message.id()!));
  }

  protected tick(): void {
    const now = Date.now();
    const messages = this.timed();

    this.startOwnCountdowns(messages, now);
    this.seen = this.key(messages);

    messages.forEach((message) => {
      if (!leaving.has(message.id()!) && expired(timerAttrs(message), now)) leave(message.id()!);
    });

    if (messages.length) m.redraw();

    if (!this.channel && messages.length && now - this.lastPoll >= POLL_MS && document.visibilityState === 'visible') {
      this.lastPoll = now;
      this.poll(messages);
    }

    const deadlines = messages.map((message) => deadline(timerAttrs(message))).filter((end): end is number => end !== null);

    const next = nextTick(deadlines, now);

    this.timer = window.setTimeout(() => this.tick(), this.channel ? next : Math.min(next, POLL_MS));
  }

  /**
   * "From reading": the reader's own countdown starts once their read state passes a message, as the
   * server records it. Shown at once rather than after the next check.
   */
  protected startOwnCountdowns(messages: Model[], now: number): void {
    const readUpTo = this.stream.attrs.dialog.lastReadMessageId() || 0;
    const me = app.session.user;

    messages.forEach((message) => {
      const seconds = message.attribute<number>('mayflySeconds');
      const own = (message as Model & { user(): unknown }).user() === me;

      if (own || message.attribute('mayflyMode') !== READ || message.attribute('mayflyEndsAt') || Number(message.id()) > readUpTo) return;

      message.pushAttributes({ mayflyEndsAt: new Date(now + seconds * 1000).toISOString() });
    });
  }

  /** The sender's clocks start once everyone has read their messages. */
  protected started(expiries: Record<string, string>): void {
    const me = app.session.user;

    this.timed().forEach((message) => {
      const at = expiries[message.id()!];

      if (at && (message as Model & { user(): unknown }).user() === me) message.pushAttributes({ mayflyEndsAt: at });
    });

    m.redraw();
  }

  protected reloadDialog(): void {
    app.store.find('dialogs', this.stream.attrs.dialog.id()!).then(
      () => m.redraw(),
      () => {
        // app.request has already told the reader; the conversation stays as it was.
      }
    );
  }

  protected poll(messages: Model[]): void {
    const ids = messages.slice(-100).map((message) => message.id()!);

    app.store
      .find<Expiry[]>('mayfly-expiries', { filter: { messages: ids.join(',') } }, undefined, {
        errorHandler: () => {
          // A background check shows no alert: it is simply tried again on the next one.
        },
      })
      .then((rows) => {
        const found = new Map(rows.map((row) => [row.id()!, row]));

        ids.forEach((id) => {
          const row = found.get(id);
          const message = messages.find((candidate) => candidate.id() === id)!;

          if (!row) leave(id);
          else if (row.endsAt() && row.endsAt() !== message.attribute('mayflyEndsAt')) message.pushAttributes({ mayflyEndsAt: row.endsAt() });
        });
      })
      .catch(() => {
        // Already handled above: nothing changes until the next check.
      });
  }
}
