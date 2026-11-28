import app from 'flarum/admin/app';
import Extend from 'flarum/common/extenders';

const EXT = 'ernestdefoe-mayfly';
const t = (key: string) => app.translator.trans(`${EXT}.admin.${key}`, {}, true);
const setting = (key: string) => `${EXT}.${key}`;

// Keys are seconds; JS lists integer-like keys in ascending order, which is the order wanted here.
const OPTIONS = [300, 3600, 86400, 604800, 2419200];
const durations = (withOff: boolean) =>
  Object.fromEntries([
    ...(withOff ? [['0', app.translator.trans(`${EXT}.lib.off`, {}, true)]] : []),
    ...OPTIONS.map((seconds) => [String(seconds), app.translator.trans(`${EXT}.lib.duration.${seconds}`, {}, true)]),
  ]);
const modes = () => ({ sent: t('settings.mode_sent'), read: t('settings.mode_read') });

export default [
  new Extend.Admin()
    .setting(() => ({ setting: setting('enabled'), type: 'boolean', label: t('settings.enabled_label'), help: t('settings.enabled_help') }), 100)
    .setting(
      () => ({
        setting: setting('max_seconds'),
        type: 'select',
        label: t('settings.max_label'),
        help: t('settings.max_help'),
        options: durations(false),
      }),
      90
    )
    .setting(() => ({ setting: setting('read_mode'), type: 'boolean', label: t('settings.read_mode_label'), help: t('settings.read_mode_help') }), 80)
    .setting(
      () => ({
        setting: setting('default_seconds'),
        type: 'select',
        label: t('settings.default_label'),
        help: t('settings.default_help'),
        options: durations(true),
      }),
      70
    )
    .setting(() => ({ setting: setting('default_mode'), type: 'select', label: t('settings.default_mode_label'), options: modes() }), 69)
    .setting(
      () => ({
        setting: setting('forced_seconds'),
        type: 'select',
        label: t('settings.forced_label'),
        help: t('settings.forced_help'),
        options: durations(true),
      }),
      60
    )
    .setting(() => ({ setting: setting('forced_mode'), type: 'select', label: t('settings.forced_mode_label'), options: modes() }), 59)
    .customSetting(
      () => (
        <div className="Form-group Mayfly-limits">
          <label>{t('settings.limits_heading')}</label>
          <p className="helpText">{t('settings.limits_text')}</p>
        </div>
      ),
      50
    )
    .permission(
      () => ({ permission: 'ernestdefoe-mayfly.setTimer', icon: 'fas fa-hourglass-half', label: t('permissions.set_timer_label') }),
      'reply',
      50
    ),
];
