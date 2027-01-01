import app from 'flarum/admin/app';
import SettingsSection from 'flarum/admin/components/SettingsSection';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Alert from 'flarum/common/components/Alert';
import Button from 'flarum/common/components/Button';
import FormGroup from 'flarum/common/components/FormGroup';
import Stream from 'flarum/common/utils/Stream';
import extractText from 'flarum/common/utils/extractText';
import type Mithril from 'mithril';
import readAuthentication, { type Authentication, type AuthenticationResult } from '../utils/readAuthentication';
import CheckList, { type CheckItem, type Status } from './CheckList';

export interface TestDeliveryAttrs extends ComponentAttrs {
  unsaved: boolean;
  onsent: () => void;
}

const methods = ['spf', 'dkim', 'dmarc'] as const;

const trans = (key: string, params = {}) => app.translator.trans(`datlechin-mail-health.admin.test.${key}`, params);

export default class TestDelivery extends Component<TestDeliveryAttrs> {
  email = Stream(app.session.user!.email() ?? '');
  source = Stream('');
  sending = false;
  sentTo: string | null = null;
  error: string | null = null;

  view() {
    return (
      <SettingsSection id="mail-health-test" label={trans('title')} description={trans('help')}>
        <form className="Form" onsubmit={this.send.bind(this)}>
          <FormGroup type="email" label={trans('email_label')} help={trans('email_help')} stream={this.email} required />
          <div className="Form-group Form-controls">
            <Button className="Button" type="submit" loading={this.sending} disabled={this.attrs.unsaved || !this.email().trim()}>
              {trans('send_button')}
            </Button>
          </div>
          <div aria-live="polite">
            {this.sentTo !== null && (
              <Alert type="success" className="MailHealth-alert" dismissible={false}>
                {trans('sent', { email: this.sentTo })}
              </Alert>
            )}
            {this.error !== null && (
              <Alert type="error" className="MailHealth-alert" dismissible={false} title={trans('not_sent')}>
                <span dir="ltr">{this.error}</span>
              </Alert>
            )}
          </div>
        </form>
        <FormGroup
          type="textarea"
          className="MailHealth-source"
          label={trans('source_label')}
          help={trans('source_help')}
          stream={this.source}
          rows={6}
          dir="ltr"
          spellcheck="false"
          placeholder="Authentication-Results: mx.google.com; dkim=pass ..."
        />
        <div aria-live="polite">{this.results()}</div>
      </SettingsSection>
    );
  }

  results(): Mithril.Children {
    if (!this.source().trim()) return null;

    const authentication = readAuthentication(this.source());

    if (!authentication) return <p className="helpText">{trans('source_not_found')}</p>;

    const verdict = this.verdict(authentication);

    return (
      <>
        <Alert type={verdict === 'good' ? 'success' : verdict === 'bad' ? 'error' : 'warning'} className="MailHealth-alert" dismissible={false}>
          {trans(`verdict.${verdict}`, {
            server: authentication.server || trans('unknown_server'),
            domain: authentication.dmarc?.domain ?? trans('unknown_domain'),
          })}
        </Alert>
        <CheckList items={methods.map((method) => this.item(method, authentication[method], verdict))} />
      </>
    );
  }

  verdict({ spf, dkim, dmarc }: Authentication): 'good' | 'partial' | 'bad' {
    if (dmarc?.result === 'pass') return 'good';
    if (dmarc?.result === 'fail') return 'bad';

    return spf?.result === 'pass' || dkim?.result === 'pass' ? 'partial' : 'bad';
  }

  item(method: (typeof methods)[number], result: AuthenticationResult | null, verdict: string): CheckItem {
    const code = !result || result.result === 'none' ? 'none' : result.result === 'pass' ? 'pass' : 'fail';
    const status: Status = code === 'pass' ? 'ok' : verdict === 'bad' && code === 'fail' ? 'error' : 'warning';

    return {
      key: method,
      status,
      title: method.toUpperCase(),
      text: trans(`${method}.${code}`, { domain: result?.domain ?? extractText(trans('unknown_domain')), result: result?.result ?? 'none' }),
    };
  }

  async send(event: SubmitEvent): Promise<void> {
    event.preventDefault();

    const email = this.email().trim();

    this.sending = true;
    this.sentTo = null;
    this.error = null;

    try {
      const { sent, error } = await app.request<{ sent: boolean; error: string | null }>({
        method: 'POST',
        url: `${app.forum.attribute('apiUrl')}/mail-health/test`,
        body: { email },
      });

      if (sent) this.sentTo = email;
      else this.error = error;

      this.attrs.onsent();
    } catch {
      // Core shows the error.
    } finally {
      this.sending = false;
      m.redraw();
    }
  }
}
