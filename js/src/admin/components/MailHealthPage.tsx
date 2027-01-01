import app from 'flarum/admin/app';
import ExtensionPage from 'flarum/admin/components/ExtensionPage';
import LinkButton from 'flarum/common/components/LinkButton';

export default class MailHealthPage extends ExtensionPage {
  content() {
    return (
      <div className="ExtensionPage-settings">
        <div className="container">
          <p className="helpText">{app.translator.trans('datlechin-mail-health.admin.page.text')}</p>
          <LinkButton className="Button Button--primary" icon="fas fa-stethoscope" href={app.route('mail', { tab: 'health' })}>
            {app.translator.trans('datlechin-mail-health.admin.page.button')}
          </LinkButton>
        </div>
      </div>
    );
  }
}
