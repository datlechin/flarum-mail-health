import app from 'flarum/admin/app';
import { extend } from 'flarum/common/extend';
import AlertWidget from 'flarum/admin/components/AlertWidget';
import DashboardPage from 'flarum/admin/components/DashboardPage';
import Link from 'flarum/common/components/Link';

export default function addDashboardAlert() {
  extend(DashboardPage.prototype, 'availableWidgets', function (items) {
    const count = app.data.mailHealthFailures;

    if (!count) return;

    items.add(
      'mail-health',
      <AlertWidget
        alert={{
          type: 'error',
          dismissible: false,
          controls: [
            <Link className="Button Button--link" href={app.route('mail', { tab: 'health' })}>
              {app.translator.trans('datlechin-mail-health.admin.alert.button')}
            </Link>,
          ],
        }}
      >
        {app.translator.trans('datlechin-mail-health.admin.alert.text', { count })}
      </AlertWidget>,
      103
    );
  });
}
