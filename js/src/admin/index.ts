import app from 'flarum/admin/app';
import addDashboardAlert from './addDashboardAlert';
import addHealthTab from './addHealthTab';

export { default as extend } from './extend';

app.initializers.add('datlechin-mail-health', () => {
  addHealthTab();
  addDashboardAlert();
});
