import app from 'flarum/admin/app';
import SettingsSection from 'flarum/admin/components/SettingsSection';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Button from 'flarum/common/components/Button';
import Link from 'flarum/common/components/Link';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import Placeholder from 'flarum/common/components/Placeholder';
import humanTime from 'flarum/common/helpers/humanTime';
import type Mithril from 'mithril';
import type FailuresState from '../states/FailuresState';
import type { FailureGroup } from '../states/FailuresState';
import CheckList from './CheckList';

export interface FailureListAttrs extends ComponentAttrs {
  state: FailuresState;
  reportsBounces: boolean;
}

const trans = (key: string, params = {}) => app.translator.trans(`datlechin-mail-health.admin.failures.${key}`, params);

export default class FailureList extends Component<FailureListAttrs> {
  oninit(vnode: Mithril.Vnode<FailureListAttrs, this>) {
    super.oninit(vnode);

    this.attrs.state.load();
  }

  view() {
    return (
      <SettingsSection id="mail-health-failures" label={trans('title')} description={trans('help')}>
        {this.content()}
        {this.attrs.reportsBounces && <p className="helpText">{trans('bounces', { a: <Link href={app.route('mail', { tab: 'bounces' })} /> })}</p>}
      </SettingsSection>
    );
  }

  content(): Mithril.Children {
    const { groups, loading } = this.attrs.state;

    if (!groups) return loading ? <LoadingIndicator /> : null;
    if (!groups.length) return <Placeholder text={trans('empty')} />;

    return (
      <div className="Form-group">
        <CheckList
          items={groups.map((group) => ({
            key: String(group.id),
            status: group.resolved ? 'unknown' : 'error',
            title: trans('count', { count: group.count }),
            text: this.summary(group),
            detail: group.reason,
          }))}
        />
        <Button className="Button" onclick={() => this.clear()}>
          {trans('clear_button')}
        </Button>
      </div>
    );
  }

  summary(group: FailureGroup): Mithril.Children {
    const more = group.userCount - group.users.length;

    return [
      trans(group.resolved ? 'last_resolved' : 'last', { time: humanTime(new Date(group.lastFailedAt)) }),
      group.users.length ? [' ', trans(more > 0 ? 'users_more' : 'users', { users: group.users.join(', '), count: more })] : null,
    ];
  }

  async clear(): Promise<void> {
    const confirmed = await app.confirm({ message: trans('clear_confirmation'), confirmText: trans('clear_button') });

    if (confirmed) await this.attrs.state.clear();
  }
}
