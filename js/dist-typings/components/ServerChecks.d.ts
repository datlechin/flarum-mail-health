import Component, { type ComponentAttrs } from 'flarum/common/Component';
import type Mithril from 'mithril';
import { type Status } from './CheckList';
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
declare const groups: readonly ["connection", "domain"];
type Group = (typeof groups)[number];
export default class ServerChecks extends Component<ServerChecksAttrs> {
    results: Partial<Record<Group, CheckResult[]>>;
    running: Set<"connection" | "domain">;
    view(): JSX.Element;
    group(group: Group): Mithril.Children;
    run(): Promise<unknown>;
    runGroup(group: Group): Promise<void>;
}
export {};
