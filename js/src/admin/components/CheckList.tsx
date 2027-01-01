import app from 'flarum/admin/app';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Icon from 'flarum/common/components/Icon';
import type Mithril from 'mithril';

export type Status = 'ok' | 'warning' | 'error' | 'unknown';

export interface CheckItem {
  key: string;
  status: Status;
  title: Mithril.Children;
  text: Mithril.Children;
  detail?: string | null;
}

export interface CheckListAttrs extends ComponentAttrs {
  items: CheckItem[];
}

const icons: Record<Status, string> = {
  ok: 'fas fa-check-circle',
  warning: 'fas fa-exclamation-triangle',
  error: 'fas fa-times-circle',
  unknown: 'fas fa-question-circle',
};

export default class CheckList extends Component<CheckListAttrs> {
  view() {
    return (
      <ul className="MailHealthChecks">
        {this.attrs.items.map(({ key, status, title, text, detail }) => (
          <li key={key} className={`MailHealthChecks-item MailHealthChecks-item--${status}`}>
            <Icon name={icons[status]} className="MailHealthChecks-icon" />
            <div className="MailHealthChecks-content">
              <span className="sr-only">{app.translator.trans(`datlechin-mail-health.admin.status.${status}`)} </span>
              <strong>{title}</strong>
              <p>{text}</p>
              {!!detail && (
                <code className="MailHealthChecks-detail" dir="ltr">
                  {detail}
                </code>
              )}
            </div>
          </li>
        ))}
      </ul>
    );
  }
}
