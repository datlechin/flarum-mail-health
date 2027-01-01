import mq from 'mithril-query';
import app from 'flarum/admin/app';
import FailureList from '../../src/admin/components/FailureList';
import ServerChecks from '../../src/admin/components/ServerChecks';
import TestDelivery from '../../src/admin/components/TestDelivery';
import FailuresState from '../../src/admin/states/FailuresState';
import bootstrap, { answer, settle } from '../bootstrap';

const result = (check: string, status: string, code: string, params = {}, detail: string | null = null) => ({ check, status, code, params, detail });

beforeEach(bootstrap);

describe('ServerChecks', () => {
  it('shows both groups, with what the server said', async () => {
    const request = answer(
      { results: [result('login', 'error', 'failed', { username: 'forum' }, '535 <b>no</b>')] },
      { results: [result('spf', 'ok', 'provider')] }
    );
    const checks = mq(ServerChecks, { unsaved: false } as any);

    checks.click('.Button--primary');
    expect(checks).toHaveElement('.LoadingIndicator');
    await settle();
    checks.redraw();

    expect(request.mock.calls.map(([options]: any) => options.url.split('/mail-health/')[1])).toEqual(['connection', 'domain']);
    expect(checks).toHaveElement('.MailHealthChecks-item--error');
    expect(checks).toContainRaw('password for forum');
    expect(checks.first('.MailHealthChecks-detail').textContent).toBe('535 <b>no</b>');
    expect(checks).toHaveElement('.MailHealthChecks-item--ok');
    expect(checks).not.toHaveElement('.LoadingIndicator');
  });

  it('keeps one group when the other fails', async () => {
    answer(new Error('500'), { results: [result('spf', 'ok', 'provider')] });
    const checks = mq(ServerChecks, { unsaved: false } as any);

    checks.click('.Button--primary');
    await settle();
    checks.redraw();

    expect(checks.find('.MailHealthChecks').length).toBe(1);
  });

  it('waits for changes to be saved', () => {
    const checks = mq(ServerChecks, { unsaved: true } as any);

    expect(checks.first('.Button--primary').getAttribute('disabled')).not.toBeNull();
    expect(checks).toContainRaw('Save your changes first');
  });
});

describe('TestDelivery', () => {
  const mount = () => mq(TestDelivery, { unsaved: false, onsent: () => {} } as any);

  it('starts with the address of the admin and says where the email went', async () => {
    const request = answer({ sent: true, error: null });
    const test = mount();

    test.trigger('form', 'submit');
    await settle();
    test.redraw();

    expect((request.mock.calls[0][0] as any).body).toEqual({ email: 'admin@example.com' });
    expect(test).toContainRaw('Sent to admin@example.com');
  });

  it('shows why the email was not sent', async () => {
    answer({ sent: false, error: 'Connection refused' });
    const test = mount();

    test.trigger('form', 'submit');
    await settle();
    test.redraw();

    expect(test.first('.Alert--error').textContent).toContain('Connection refused');
  });

  it.each([
    ['mx.a; dmarc=pass header.from=a.com; spf=fail smtp.mailfrom=b.com', 'success', 0],
    ['mx.a; dmarc=fail header.from=a.com; spf=pass smtp.mailfrom=b.com', 'error', 1],
    ['mx.a; spf=pass smtp.mailfrom=a.com', 'warning', 0],
    ['mx.a; spf=softfail smtp.mailfrom=a.com; dkim=none', 'error', 1],
  ])('judges %s', (header, type, errors) => {
    const test = mount();

    test.setValue('textarea', `Authentication-Results: ${header}`);

    expect(test).toHaveElement(`.Alert--${type}`);
    expect(test.find('.MailHealthChecks-item--error').length).toBe(errors);
  });

  it('sends the headers nowhere', () => {
    const request = answer();
    const test = mount();

    test.setValue('textarea', 'Authentication-Results: mx.a; dmarc=pass header.from=a.com');

    expect(request).not.toHaveBeenCalled();
  });
});

describe('FailureList', () => {
  const group = (attributes = {}) => ({
    id: 1,
    reason: 'Connection refused',
    count: 7,
    lastFailedAt: new Date().toISOString(),
    resolved: false,
    userCount: 7,
    users: ['hana', 'minh'],
    ...attributes,
  });

  it('shows who was affected', async () => {
    answer({ failures: [group(), group({ id: 2, resolved: true, users: [], userCount: 0 })] });
    const list = mq(FailureList, { state: new FailuresState(), reportsBounces: false } as any);
    await settle();
    list.redraw();

    expect(list).toContainRaw('7 emails');
    expect(list).toContainRaw('hana, minh and 5 more');
    expect(list.find('.MailHealthChecks-item--error').length).toBe(1);
    expect(list.find('.MailHealthChecks-item--unknown').length).toBe(1);
  });

  it('clears the list once confirmed', async () => {
    const request = answer({ failures: [group()] }, undefined);
    const list = mq(FailureList, { state: new FailuresState(), reportsBounces: false } as any);
    await settle();
    list.redraw();

    app.confirm = (async () => false) as any;
    list.click('.Button');
    await settle();
    expect(request).toHaveBeenCalledTimes(1);

    app.confirm = (async () => true) as any;
    list.click('.Button');
    await settle();
    list.redraw();

    expect((request.mock.calls[1][0] as any).method).toBe('DELETE');
    expect(list).toContainRaw('No failed emails.');
  });
});
