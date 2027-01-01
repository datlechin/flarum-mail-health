import app from 'flarum/admin/app';
import ExtensionPage, { type ExtensionPageAttrs } from 'flarum/admin/components/ExtensionPage';
import Form from 'flarum/common/components/Form';
import LinkButton from 'flarum/common/components/LinkButton';
import type Mithril from 'mithril';

export default class MailHealthPage extends ExtensionPage {
  sections(vnode: Mithril.VnodeDOM<ExtensionPageAttrs, this>) {
    const items = super.sections(vnode);

    items.remove('permissions');

    return items;
  }

  content() {
    return (
      <div className="ExtensionPage-settings">
        <div className="container">
          <Form>
            <div className="Form-group">
              <div className="helpText">{app.translator.trans('datlechin-mail-health.admin.page.text')}</div>
              <LinkButton className="Button Button--primary" icon="fas fa-stethoscope" href={app.route('mail', { tab: 'health' })}>
                {app.translator.trans('datlechin-mail-health.admin.page.button')}
              </LinkButton>
            </div>
          </Form>
        </div>
      </div>
    );
  }
}
