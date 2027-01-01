import Component, { type ComponentAttrs } from 'flarum/common/Component';
import type Mithril from 'mithril';
import { type Authentication, type AuthenticationResult } from '../utils/readAuthentication';
import { type CheckItem } from './CheckList';
export interface TestDeliveryAttrs extends ComponentAttrs {
    unsaved: boolean;
    onsent: () => void;
}
declare const methods: readonly ["spf", "dkim", "dmarc"];
export default class TestDelivery extends Component<TestDeliveryAttrs> {
    email: any;
    source: any;
    sending: boolean;
    sentTo: string | null;
    error: string | null;
    view(): JSX.Element;
    results(): Mithril.Children;
    verdict({ spf, dkim, dmarc }: Authentication): 'good' | 'partial' | 'bad';
    item(method: (typeof methods)[number], result: AuthenticationResult | null, verdict: string): CheckItem;
    send(event: SubmitEvent): Promise<void>;
}
export {};
