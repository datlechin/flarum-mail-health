import app from 'flarum/admin/app';
import { extend } from 'flarum/common/extend';
import MailPage from 'flarum/admin/components/MailPage';
import FailureList from './components/FailureList';
import ServerChecks from './components/ServerChecks';
import TestDelivery from './components/TestDelivery';
import FailuresState from './states/FailuresState';

export default function addHealthTab() {
  extend(MailPage.prototype, 'oninit', function () {
    this.mailFailures = new FailuresState();
  });

  extend(MailPage.prototype, 'settingsTabs', function (tabs) {
    tabs.splice(tabs.findIndex((tab) => tab.id === 'test') + 1, 0, {
      id: 'health',
      icon: 'fas fa-stethoscope',
      label: app.translator.trans('datlechin-mail-health.admin.tab'),
      items: ['mail-health-checks', 'mail-health-test', 'mail-health-failures'],
    });
  });

  extend(MailPage.prototype, 'sectionItems', function (items) {
    const unsaved = this.unsavedTabs().size > 0;

    items.add('mail-health-checks', <ServerChecks unsaved={unsaved} />, -15);
    items.add('mail-health-test', <TestDelivery unsaved={unsaved} onsent={() => this.mailFailures.load()} />, -16);
    items.add('mail-health-failures', <FailureList state={this.mailFailures} reportsBounces={this.status!.canReceiveWebhooks} />, -17);
  });
}
