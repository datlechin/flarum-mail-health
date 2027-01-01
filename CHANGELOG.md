# Changelog

All notable changes to this extension are listed here. It follows [Semantic Versioning](https://semver.org) and the [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) format.

## [1.0.0] - 2027-01-01

### Added

- A Health tab on the Email page.
- Checks of the email settings, SMTP connection and login, without sending an email.
- Checks of the domain's SPF, DKIM and DMARC records.
- A test email, and an explanation of the headers it arrived with.
- A list of emails that could not be sent, kept for 30 days, and a dashboard alert.
- `php flarum mail-health:prune`, run daily, deletes old failures.
- English and Vietnamese.

[1.0.0]: https://github.com/datlechin/flarum-mail-health/releases/tag/v1.0.0
