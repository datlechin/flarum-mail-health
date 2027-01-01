import ExtensionPage, { type ExtensionPageAttrs } from 'flarum/admin/components/ExtensionPage';
import type Mithril from 'mithril';
export default class MailHealthPage extends ExtensionPage {
    sections(vnode: Mithril.VnodeDOM<ExtensionPageAttrs, this>): import("flarum/common/utils/ItemList").default<Mithril.Children>;
    content(): JSX.Element;
}
