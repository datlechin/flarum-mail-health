import app from 'flarum/admin/app';
import SettingsSection from 'flarum/admin/components/SettingsSection';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Alert from 'flarum/common/components/Alert';
import Button from 'flarum/common/components/Button';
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
        <form className="Form-group" onsubmit={this.send.bind(this)}>
          <label for="mail-health-email">{trans('email_label')}</label>
          <div className="helpText" id="mail-health-email-help">
            {trans('email_help')}
          </div>
          <div className="MailHealth-send">
            <input id="mail-health-email" className="FormControl" type="email" required aria-describedby="mail-health-email-help" bidi={this.email} />
            <Button className="Button" type="submit" loading={this.sending} disabled={this.attrs.unsaved || !this.email().trim()}>
              {trans('send_button')}
            </Button>
          </div>
          <div className="MailHealth-results" aria-live="polite">
            {this.sentTo !== null && <p className="helpText">{trans('sent', { email: this.sentTo })}</p>}
            {this.error !== null && (
              <Alert type="error" dismissible={false}>
                {trans('not_sent')} <code dir="ltr">{this.error}</code>
              </Alert>
            )}
          </div>
        </form>
        <div className="Form-group">
          <label for="mail-health-source">{trans('source_label')}</label>
          <div className="helpText" id="mail-health-source-help">
            {trans('source_help')}
          </div>
          <textarea
            id="mail-health-source"
            className="FormControl MailHealth-source"
            rows={6}
            dir="ltr"
            spellcheck="false"
            aria-describedby="mail-health-source-help"
            placeholder="Authentication-Results: mx.google.com; dkim=pass ..."
            bidi={this.source}
          />
          <div className="MailHealth-results" aria-live="polite">
            {this.results()}
          </div>
        </div>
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
        <Alert type={verdict === 'good' ? 'success' : verdict === 'bad' ? 'error' : 'warning'} dismissible={false}>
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
