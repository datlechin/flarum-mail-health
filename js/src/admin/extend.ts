import app from 'flarum/admin/app';
import Extend from 'flarum/common/extenders';
import MailHealthPage from './components/MailHealthPage';

const trans = (key: string) => app.translator.trans(`datlechin-mail-health.admin.${key}`, {}, true);

export default [
  new Extend.Admin().page(MailHealthPage).generalIndexItems('settings', () =>
    ['checks', 'test', 'failures'].map((section) => ({
      id: `mail-health-${section}`,
      tree: [trans('tab')],
      label: trans(`${section}.title`),
      help: trans(`${section}.help`),
      link: app.route('mail', { tab: 'health' }),
    }))
  ),
];
