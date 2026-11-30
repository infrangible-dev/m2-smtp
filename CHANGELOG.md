# Changelog

## 2.0.0

### Breaking changes

- Requires Magento 2.4.6 or newer and PHP 8.1 or newer. Magento 2.3 to 2.4.5 and PHP 7.1 to 8.0 are no longer
  supported; use version 1.x for these.
- Requires `infrangible/m2-backend-widget` 4.0, `infrangible/m2-core` 5.0.8, `infrangible/m2-foundation` 3.0,
  `infrangible/m2-simple-mail` 2.0, `fewedev/base` 2.4, the Magento modules Backend, Config, Cron, Eav, Email and
  Store, and the PHP extensions `filter` and `mbstring`.
- Sends the emails with a plugin on `Magento\Framework\Mail\TransportInterface::sendMessage()`
  (`Plugin\Framework\Mail\Transport`), which replaces `Plugin\TransportInterface`, `Model\Transport` and
  `Helper\Data`.
- Log entries older than 90 days are deleted every night (setting Log > Retention in Days).

### Added

- Magento 2.4.8 and newer: the emails, which Magento builds with Symfony Mime, are sent with Symfony Mailer. Before, the
  module only worked with Laminas Mail (Magento 2.4.7 and older).
- The log shows the server that sent an email, and the errors of the servers that failed before.
- Settings to keep the content of the emails out of the log (it contains personal data of the customers) and for the
  retention time of the log.
- The test email can be sent to several receivers.
- Translations into 24 locales.

### Fixed

- The passwords of the servers are stored encrypted. The password of the second server was stored as plain text; the
  update encrypts the saved passwords.
- The test email is sent through the selected server only, with the settings entered on the page, also before they are
  saved. It is sent with POST, so that the entered password no longer ends up in the URL and the logs of web servers.
- Only admin users who may change the configuration of SMTP can send the test email, and only admin users with the
  ACL resource of the log (`Infrangible_Smtp::smtp_log`) can open the log. Before, the log needed a resource that was
  not declared.
- The test email checks the server, the sender identity and the receivers, and reports invalid input.
- The return path of Magento's setting "Set Return-Path" is used for the emails sent through the servers.
- An email whose log entry cannot be saved is still sent; the error is written to the system log.
- The content of an email in the log is shown in a sandbox: scripts in the email do not run in the admin.

### Changed

- The settings Encryption (None, STARTTLS, SSL/TLS) and Authentication (None, PLAIN, LOGIN, CRAM-MD5) have readable
  labels; the stored values are unchanged.
- The settings can be made per website and store view.
- The table `smtp_log` is declared in `etc/db_schema.xml` instead of `Setup\InstallSchema`, with a column for the
  server, an index on the creation time and a larger column for the content.
- The module is loaded after the Infrangible and Magento modules it uses.
- Checks with PHPStan level 9, the Magento coding standard and unit tests on every push.
