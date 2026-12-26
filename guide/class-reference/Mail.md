# Oikaze\Mail

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [LogMailer](./Mail/LogMailer.md) | class | PSR-3 backed mailer (M30): mail bodies go to the log (default file logger / StreamTarget) instead of the network. The default Oikaze mailer — works in tests and never loses messages: |
| [MailerInterface](./Mail/MailerInterface.md) | interface | Mailing contract (M30) |
| [Message](./Mail/Message.md) | class | Value object for outgoing mail (M30). Fluent builder: |
| [PhpMailer](./Mail/PhpMailer.md) | class | PHP mail() based mailer (M30). Subject and From are encoded for RFC 2047; text bodies are sent as 8-bit UTF-8 |
| [SymfonyMailer](./Mail/SymfonyMailer.md) | class | Symfony Mailer backed mailer (M54): full SMTP/Sendmail and commercial transport support (SES, Postmark, Mailgun, Brevo, ...) plus MIME attachments and multipart/alternative, behind the framework contract {@see MailerInterface}: |
