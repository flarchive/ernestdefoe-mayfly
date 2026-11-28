import app from 'flarum/forum/app';
import FormModal, { type IFormModalAttrs } from 'flarum/common/components/FormModal';
import Button from 'flarum/common/components/Button';
import type Model from 'flarum/common/Model';
import Stream from 'flarum/common/utils/Stream';
import type Mithril from 'mithril';
import { durationLabel, READ, SENT } from '../timer';

export interface TimerModalAttrs extends IFormModalAttrs {
  dialog: Model;
}

/** Choose the conversation's timer: off or one of the admin's choices, counted from sending or reading. */
export default class TimerModal extends FormModal<TimerModalAttrs> {
  protected seconds!: Stream<number>;
  protected mode!: Stream<string>;

  oninit(vnode: Mithril.Vnode<TimerModalAttrs, this>) {
    super.oninit(vnode);

    this.seconds = Stream(this.attrs.dialog.attribute<number | null>('mayflySeconds') || 0);
    this.mode = Stream(this.attrs.dialog.attribute<string | null>('mayflyMode') || SENT);
  }

  className() {
    return 'Modal--small Mayfly-modal';
  }

  title() {
    return app.translator.trans('ernestdefoe-mayfly.forum.timer_modal.title');
  }

  content() {
    const options = [0, ...(app.forum.attribute<number[]>('mayflyOptions') || [])];
    const readMode = app.forum.attribute<boolean>('mayflyReadMode');
    const longest = options[options.length - 1];

    return (
      <div className="Modal-body">
        <p className="helpText Mayfly-intro">{app.translator.trans('ernestdefoe-mayfly.forum.timer_modal.intro')}</p>

        <fieldset className="Form-group Mayfly-choices">
          <legend>{app.translator.trans('ernestdefoe-mayfly.forum.timer_modal.duration_label')}</legend>
          {options.map((seconds) => (
            <label className="Mayfly-choice" key={seconds}>
              <input type="radio" name="mayfly-seconds" value={seconds} checked={this.seconds() === seconds} onchange={() => this.seconds(seconds)} />
              <span>{seconds ? durationLabel(seconds) : app.translator.trans('ernestdefoe-mayfly.lib.off')}</span>
            </label>
          ))}
        </fieldset>

        {readMode && this.seconds() ? (
          <fieldset className="Form-group Mayfly-choices">
            <legend>{app.translator.trans('ernestdefoe-mayfly.forum.timer_modal.mode_label')}</legend>
            {[SENT, READ].map((mode) => (
              <label className="Mayfly-choice Mayfly-choice--mode" key={mode}>
                <input type="radio" name="mayfly-mode" value={mode} checked={this.mode() === mode} onchange={() => this.mode(mode)} />
                <span>
                  <strong>{app.translator.trans(`ernestdefoe-mayfly.forum.timer_modal.mode_${mode}`)}</strong>
                  <span className="helpText">
                    {app.translator.trans(`ernestdefoe-mayfly.forum.timer_modal.mode_${mode}_help`, { duration: durationLabel(longest) })}
                  </span>
                </span>
              </label>
            ))}
          </fieldset>
        ) : null}

        <p className="helpText Mayfly-honesty">{app.translator.trans('ernestdefoe-mayfly.forum.timer_modal.honesty')}</p>

        <div className="Form-group">
          <Button className="Button Button--primary" type="submit" loading={this.loading}>
            {app.translator.trans('ernestdefoe-mayfly.forum.timer_modal.save_button')}
          </Button>
        </div>
      </div>
    );
  }

  onsubmit(e: SubmitEvent) {
    e.preventDefault();

    this.loading = true;

    const seconds = this.seconds();
    const mode = seconds && app.forum.attribute<boolean>('mayflyReadMode') ? this.mode() : SENT;

    this.attrs.dialog
      .save({ mayflyTimer: { seconds, mode } })
      .then(() => this.hide())
      .catch(() => {
        // app.request has already shown the error; the form stays open to try again.
      })
      .finally(() => {
        this.loading = false;
        m.redraw();
      });
  }
}
