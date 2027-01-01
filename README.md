# Mail Health

[![License](https://img.shields.io/badge/license-MIT-blue.svg)](https://github.com/datlechin/flarum-mail-health/blob/main/LICENSE.md) [![Latest Stable Version](https://img.shields.io/packagist/v/datlechin/flarum-mail-health.svg)](https://packagist.org/packages/datlechin/flarum-mail-health) [![Total Downloads](https://img.shields.io/packagist/dt/datlechin/flarum-mail-health.svg)](https://packagist.org/packages/datlechin/flarum-mail-health) [![Sponsor](https://img.shields.io/github/sponsors/datlechin?logo=githubsponsors&label=Sponsor)](https://github.com/sponsors/datlechin)

Find out why your forum's emails don't arrive.

![The checks found a wrong password and two SPF records](https://raw.githubusercontent.com/datlechin/flarum-mail-health/main/screenshots/checks.png)

## Install

```sh
composer require datlechin/flarum-mail-health
```

Enable Mail Health under Admin > Extensions, then open the **Health** tab on the Email page. Needs Flarum 2.1.1 and PHP 8.3.

## Check the settings and domain

**Run checks** tests the saved email settings without sending an email.

| Check | Finds |
| --- | --- |
| Sending, From address | A driver that isn't set up, an address that other servers refuse |
| Server name, port | A typo in the host, a port your hosting company blocks |
| Encryption, login | SSL and TLS mixed up, an untrusted certificate, a wrong password |
| Domain, SPF, DKIM, DMARC | Records that are missing, doubled or invalid |

The server name, port, encryption and login are only checked for SMTP.

## Test delivery

![The headers of a received email, explained](https://raw.githubusercontent.com/datlechin/flarum-mail-health/main/screenshots/test.png)

Send a test email to an inbox such as Gmail, then paste its headers to see how that inbox judged SPF, DKIM and DMARC. The headers are read in your browser and sent nowhere.

## Emails that could not be sent

![Failed emails grouped by reason](https://raw.githubusercontent.com/datlechin/flarum-mail-health/main/screenshots/failures.png)

Failed emails are listed for 30 days with the reason and who should have received them. The dashboard shows an alert after 3 failures in 24 hours with no email sent since.

- The emails themselves are not kept, and email addresses are removed from the reason.
- Old failures are deleted daily. This needs [the scheduler](https://docs.flarum.org/2.x/scheduler).
- Failures are part of a member's GDPR export and are deleted with their data.

## What it can't tell

- Whether an email landed in spam. Only the inbox knows.
- Whether your server is on a blocklist.
- The name of every DKIM key. It tries the common ones, and the test email shows the one in use.
- That an email bounced later. Flarum's own Bounces tab lists those for Mailgun and Postmark.

## Update

```sh
composer update datlechin/flarum-mail-health
php flarum migrate
php flarum cache:clear
```

The [changelog](https://github.com/datlechin/flarum-mail-health/blob/main/CHANGELOG.md) lists what changed.

## Sponsors

If this extension is useful to you, you can sponsor the work via [GitHub Sponsors](https://github.com/sponsors/datlechin) or [Buy Me a Coffee](https://buymeacoffee.com/ngoquocdat).

## Links

- [Discuss](https://discuss.flarum.org/d/40811)
- [Packagist](https://packagist.org/packages/datlechin/flarum-mail-health)
- [GitHub](https://github.com/datlechin/flarum-mail-health)
- [Report an issue](https://github.com/datlechin/flarum-mail-health/issues)
