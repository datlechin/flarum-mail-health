import app from 'flarum/admin/app';

export interface FailureGroup {
  id: number;
  reason: string;
  count: number;
  lastFailedAt: string;
  resolved: boolean;
  userCount: number;
  users: string[];
}

export default class FailuresState {
  groups: FailureGroup[] | null = null;
  loading = false;

  async load(): Promise<void> {
    this.loading = true;

    try {
      const { failures } = await app.request<{ failures: FailureGroup[] }>({ method: 'GET', url: this.url() });

      this.groups = failures;
    } catch {
      // Core shows the error.
    } finally {
      this.loading = false;
      m.redraw();
    }
  }

  async clear(): Promise<void> {
    await app.request({ method: 'DELETE', url: this.url() });

    this.groups = [];
    app.data.mailHealthFailures = 0;
    m.redraw();
  }

  protected url(): string {
    return `${app.forum.attribute('apiUrl')}/mail-health/failures`;
  }
}
