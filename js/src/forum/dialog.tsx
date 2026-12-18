import app from 'flarum/forum/app';
import { extendLazy, overrideLazy } from './lazy';
import Button from 'flarum/common/components/Button';
import Icon from 'flarum/common/components/Icon';
import type Model from 'flarum/common/Model';
import type ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';
import Banner from './components/Banner';
// Bundled, not a lazy chunk: webpack's chunk loader would add more to forum.js than this 0.9 KB (gzip) dialog weighs.
import TimerModal from './components/TimerModal';
import { gone } from './leaving';

const SECTION = 'ext:flarum/messages/forum/components/DialogSection';
const HERO = 'ext:flarum/messages/forum/components/MessagesPageHero';
const LIST_ITEM = 'ext:flarum/messages/forum/components/DialogListItem';

type WithDialog = { attrs: { dialog: Model & { messageRelationshipId(name: 'firstMessage' | 'lastMessage'): string | undefined } } };

/** The banner and the timer control on a conversation, and the conversation list's previews. */
export default function applyDialog() {
  // Above the messages: the section holds only the stream; the page's hero heads the conversation (flarum/messages 2.1).
  extendLazy(SECTION, 'view', function (this: WithDialog, vdom: Mithril.Vnode) {
    if (Array.isArray(vdom.children)) vdom.children.unshift(<Banner dialog={this.attrs.dialog} />);
  });

  // The conversation's menu, on the hero.
  extendLazy(HERO, 'controlItems', function (this: WithDialog, items: ItemList<Mithril.Children>) {
    const dialog = this.attrs.dialog;

    if (!dialog?.attribute<boolean>('mayflyCanSet')) return;

    items.add(
      'mayfly',
      <Button icon="fas fa-hourglass-half" onclick={() => app.modal.show(TimerModal, { dialog })}>
        {app.translator.trans('ernestdefoe-mayfly.forum.controls.timer_button')}
      </Button>
    );
  });

  // A conversation whose messages have all disappeared stays in the list, saying so.
  overrideLazy(LIST_ITEM, 'preview', function (this: WithDialog, original: () => Mithril.Children) {
    const dialog = this.attrs.dialog;
    const last = dialog.messageRelationshipId('lastMessage');
    const timed = !!dialog.attribute<number | null>('mayflySeconds');
    const icon = timed ? (
      <Icon
        name="fas fa-hourglass-half"
        className="Mayfly-listIcon"
        aria-label={app.translator.trans('ernestdefoe-mayfly.forum.dialog_list.timed_label', {}, true)}
      />
    ) : null;

    if (!last || gone.has(last)) {
      return (
        <span className="Mayfly-preview--empty">
          {icon}
          {app.translator.trans(`ernestdefoe-mayfly.forum.dialog_list.${last ? 'disappeared' : 'no_messages'}`)}
        </span>
      );
    }

    return icon ? [icon, original()] : original();
  });
}
