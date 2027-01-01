import readAuthentication from '../../src/admin/utils/readAuthentication';

const gmail = `Delivered-To: someone@gmail.com
ARC-Authentication-Results: i=1; mx.google.com;
       dkim=fail header.i=@arc.example;
Return-Path: <bounce@mail.example.com>
Authentication-Results: mx.google.com;
       dkim=pass header.i=@example.com header.s=k1 header.b=AbC;
       dkim=pass header.i=@mailgun.org header.s=mg header.b=dEf;
       spf=pass (google.com: domain of bounce@mail.example.com designates 192.0.2.1 as permitted sender) smtp.mailfrom=bounce@mail.example.com;
       dmarc=pass (p=QUARANTINE sp=NONE dis=NONE) header.from=example.com
Subject: Test

Authentication-Results: mx.google.com; dmarc=fail header.from=body.example`;

describe('readAuthentication', () => {
  it('reads what Gmail found', () => {
    expect(readAuthentication(gmail)).toEqual({
      server: 'mx.google.com',
      spf: { result: 'pass', domain: 'mail.example.com' },
      dkim: { result: 'pass', domain: 'example.com' },
      dmarc: { result: 'pass', domain: 'example.com' },
    });
  });

  it('reads headers that lost their indentation', () => {
    expect(readAuthentication(gmail.replace(/^ +/gm, ''))).toEqual(readAuthentication(gmail));
    expect(readAuthentication(gmail.replace(/\n/g, '\r\n'))).toEqual(readAuthentication(gmail));
  });

  it('reads what Outlook found', () => {
    const source = `Authentication-Results: spf=fail (sender IP is 192.0.2.1)
 smtp.mailfrom=example.com; dkim=none (message not signed)
 header.d=none;dmarc=fail action=quarantine
 header.from=example.com;compauth=fail reason=000`;

    expect(readAuthentication(source)).toMatchObject({
      server: '',
      spf: { result: 'fail', domain: 'example.com' },
      dkim: { result: 'none' },
      dmarc: { result: 'fail', domain: 'example.com' },
    });
  });

  it('puts together headers of the same server, and leaves out those of others', () => {
    const source = `Authentication-Results: atlas.example.net; spf=softfail smtp.mailfrom=example.com
Authentication-Results: atlas.example.net; dkim=permerror header.d=example.com
Authentication-Results: forged.example; dmarc=pass header.from=example.com`;

    expect(readAuthentication(source)).toEqual({
      server: 'atlas.example.net',
      spf: { result: 'softfail', domain: 'example.com' },
      dkim: { result: 'permerror', domain: 'example.com' },
      dmarc: null,
    });
  });

  it('finds nothing in an email without results', () => {
    expect(readAuthentication('Subject: Hi\n\nHello')).toBeNull();
    expect(readAuthentication('Authentication-Results: mx.example.com; none')).toBeNull();
    expect(readAuthentication('just text')).toBeNull();
  });
});
