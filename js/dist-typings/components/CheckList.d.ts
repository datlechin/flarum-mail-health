import Component, { type ComponentAttrs } from 'flarum/common/Component';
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
export default class CheckList extends Component<CheckListAttrs> {
    view(): JSX.Element;
}
