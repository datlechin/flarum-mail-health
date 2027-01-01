import Component, { type ComponentAttrs } from 'flarum/common/Component';
import type Mithril from 'mithril';
import type FailuresState from '../states/FailuresState';
import type { FailureGroup } from '../states/FailuresState';
export interface FailureListAttrs extends ComponentAttrs {
    state: FailuresState;
    reportsBounces: boolean;
}
export default class FailureList extends Component<FailureListAttrs> {
    oninit(vnode: Mithril.Vnode<FailureListAttrs, this>): void;
    view(): JSX.Element;
    content(): Mithril.Children;
    summary(group: FailureGroup): Mithril.Children;
    clear(): Promise<void>;
}
