import app from 'flarum/admin/app';
import SettingsSection from 'flarum/admin/components/SettingsSection';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Button from 'flarum/common/components/Button';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import type Mithril from 'mithril';
import CheckList, { type Status } from './CheckList';

export interface CheckResult {
  check: string;
  status: Status;
  code: string;
  params: Record<string, string>;
  detail: string | null;
}

export interface ServerChecksAttrs extends ComponentAttrs {
  unsaved: boolean;
}

const groups = ['connection', 'domain'] as const;
type Group = (typeof groups)[number];

const trans = (key: string, params = {}) => app.translator.trans(`datlechin-mail-health.admin.checks.${key}`, params);

export default class ServerChecks extends Component<ServerChecksAttrs> {
  results: Partial<Record<Group, CheckResult[]>> = {};
  running = new Set<Group>();

  view() {
    return (
      <SettingsSection id="mail-health-checks" label={trans('title')} description={trans('help')}>
        <div className="Form-group">
          <Button className="Button Button--primary" loading={this.running.size > 0} disabled={this.attrs.unsaved} onclick={() => this.run()}>
            {trans('run_button')}
          </Button>
          {this.attrs.unsaved && <p className="helpText">{trans('unsaved')}</p>}
        </div>
        <div className="MailHealth-results" aria-live="polite" aria-busy={String(this.running.size > 0)}>
          {groups.map((group) => this.group(group))}
        </div>
      </SettingsSection>
    );
  }

  group(group: Group): Mithril.Children {
    const results = this.results[group];

    if (!this.running.has(group) && !results) return null;

    return (
      <div>
        <h4 className="MailHealth-groupTitle">{trans(`${group}_title`)}</h4>
        {this.running.has(group) ? (
          <LoadingIndicator size="medium" />
        ) : (
          <CheckList
            items={results!.map((result) => ({
              key: result.check,
              status: result.status,
              title: trans(`${result.check}.title`),
              text: trans(`${result.check}.${result.code}`, result.params),
              detail: result.detail,
            }))}
          />
        )}
      </div>
    );
  }

  run(): Promise<unknown> {
    return Promise.all(groups.map((group) => this.runGroup(group)));
  }

  async runGroup(group: Group): Promise<void> {
    this.running.add(group);
    delete this.results[group];
    m.redraw();

    try {
      const { results } = await app.request<{ results: CheckResult[] }>({
        method: 'POST',
        url: `${app.forum.attribute('apiUrl')}/mail-health/${group}`,
      });

      this.results[group] = results;
    } catch {
      // Core shows the error.
    } finally {
      this.running.delete(group);
      m.redraw();
    }
  }
}
