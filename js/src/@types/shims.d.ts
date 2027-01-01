import 'flarum/admin/AdminApplication';
import type FailuresState from '../admin/states/FailuresState';

declare module 'flarum/admin/AdminApplication' {
  interface AdminApplicationData {
    mailHealthFailures?: number;
  }
}

declare module 'flarum/admin/components/MailPage' {
  export default interface MailPage {
    mailFailures: FailuresState;
  }
}
