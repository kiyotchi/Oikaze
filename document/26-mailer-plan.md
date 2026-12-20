# 26. メール送信: Symfony Mailer 同梱(M54〜M55)

## 目的

`src/Mail/` を実運用可能な水準に引き上げるため、**Symfony Mailer(`symfony/mailer`)をコアの `require` 依存に含め**、扱いやすいラッパを提供する。

- 既存の `MailerInterface` / `Message` 契約は**不変**(Auth / Notification / Soyokaze 生成コードは無変更で動作)
- 既定のメーラーは `LogMailer` のまま(**既定挙動は一切変更なし**。メールを送るには config で差し替える)
- Transport は Symfony 側( SMTP / Sendmail / SES / Postmark / Mailgun / Brevo / Failover / RoundRobin)をそのまま利用
- MIME( multipart/alternative・添付・inline embed・DKIM )も Symfony 側で解決

## 背景(現在の実装)

| クラス | 状況 |
|---|---|
| `Message` | to/from/cc/bcc/subject/text/html/attachments/headers の DTO。アドレス・ヘッダに CRLF 検証済み |
| `MailerInterface` | `send(Message): bool`(通常の配信失敗は例外でなく false) |
| `PhpMailer` | PHP `mail()` ラッパ。**添付・multipart・SMTP・DKIM 非対応**、`mail()` の返り値粒度(送信不可の理由が取れない) |
| `LogMailer` | **既定**。PSR-3 ログに記録するだけ。`Application.php` 既定バインド |
| `Testing/FakeMailer` | テスト用記録メーラー |

`mail()` 由来の制約(リンクライアント上層の送信可否判断・Envelope 制御不可)のため、SMTP 直送や商用配信サービスとの統合は自前実装では達成困難 → Symfony Mailer のアダプタで一括解決する。

## 方針・設計

### 1. 依存の入れ方(コア require)

CLAUDE.md「実装が重いと判断した依存的導入も可とする」を適用。メールの Transport/MIME は自作で数千行規模となるため、**`symfony/mailer` を通常 `require` に含める**。

```jsonc
// composer.json
"require": {
    "symfony/mailer": "^7.4",  // PHP 8.2+ 。直接の必須依存は symfony/mime + service-contracts 系のみ
    ...
}
```

- `symfony/mailer` 自体は軽量(必須依存: `symfony/mime`, `symfony/service-contracts`, `symfony/event-dispatcher-contracts` 程度)
- 各配信サービス用のブリッジ( `symfony/sendinblue-mailer` 等 )は**入れない**(必要なときにアプリ側で追加)
- 既存 `PhpMailer`( mail()ラッパ )は代替手段として残す

### 2. `Oikaze\Mail\SymfonyMailer` アダプタ

```php
final class SymfonyMailer implements MailerInterface
{
    public ?LoggerInterface $logger = null;

    /** @param string|string[] $dsn 単一 DSN or FailoverTransport 用の複数 DSN(順序優先) */
    public function __construct(string|array $dsn = 'null://null', ?LoggerInterface $logger = null);
    public function send(Message $message): bool;
    public static function toSymfonyEmail(Message $message): Email;  // 変換単体でも再利用可
}
```

- **lazy** に `Transport::fromDsn()` / `Transports::fromDsns()` を構築(構築失敗は send 時に初めて表出。`MailerInterface` 契約どおり例外にせず `false` + `logger->error`)
- DSN 例: `smtp://localhost:1025`(Mailpit), `sendmail://default`, `smtp://user:pass@mx.example.eu`, SES/Postmark 等
- **From 空は `false`**(Envelope 送信者が無いため。Symfony は例外を投げるが契約に合わせ false に丸める)
- 変換対応表:
  | Message                | Email                                    |
  |------------------------|------------------------------------------|
  | from/to/cc/bcc (list)  | addFrom/addTo/addCc/addBcc                |
  | subject                | subject                                   |
  | text + html            | text + html(multipart/alternative 自動)   |
  | attachments            | attach( content, name, contentType )      |
  | headers (map)          | getHeaders()->addTextHeader               |
  | text/html 両者 null    | 空テキスト(本文なし送信の transport 崩壊防止) |

### 3. 既定・設定

`Application` で default は `LogMailer` のまま。メール実送信には config で差し替え:

```php
// config.php
'components' => [
    'mailer' => [
        'class' => \Oikaze\Mail\SymfonyMailer::class,
        'dsn' => 'smtp://localhost:1025',           // 例: Mailpit
        // 'dsn' => ['smtp://mx1...', 'smtp://mx2...'], // フェイルオーバー
        'logger' => ['class' => \Oikaze\Log\Logger::class],
    ],
],
```

- `MailerInterface::class` を `SymfonyMailer` に差し替えるだけなので **既存 Auth/Notification/Soyokaze・`FakeMailer` は無変更**
- `Testing/FakeMailer`・`LogMailer`・`PhpMailer` は従来どおり残す

### 4. セキュリティ上の留意

- `Message` 側で既に実施済み: アドレス/ヘッダの CRLF 検証
- `SymfonyMailer` はヘッダ名と値を `addTextHeader` へ素通し(検証は `Message::header()` で事前実行済み)
- ログに宛先/件名以上を出さない(body・DSN の認証情報はログへ書かない)

## マイルストーン

| #  | スコープ | 状態 |
|----|----------|------|
| **M54** | composer `require` 追加 + `SymfonyMailer` アダプタ(`toSymfonyEmail()` 変換・lazy Transport・失敗時 false/ログ) + 単体テスト(変換・null:// 送信・不正 DSN・From 空ガード) | ✅ 完了(2026-12-21): `symfony/mailer ^7.4`(v7.4.27)+`symfony/mime ^7.4`+`symfony/event-dispatcher ^7.4` を require(mime/event-dispatcher を 7.x に明示固定しないと php >=8.4 の 8.x が解決され、パッケージの PHP 8.2+ 制約と矛盾)・`src/Mail/SymfonyMailer.php`(単一 DSN 文字列・lazy `Transport::fromDsn()`・`Throwable` を捕捉して `logger->error` + false・Header は `addHeader()`(Mailbox ヘッダの Reply-To 等は `addTextHeader()` だと例外)・`toSymfonyEmail()` public)・設計上の発見: `Transport::fromDsns()` はフェイルオーバーではなく名前付きルーティング(`X-Transport` ヘッダ)。フェイルオーバーは DSN 構文 `failover(dsn1 dsn2)` で書く。→ 配列 DSN 対応は取り下げ・`tests/Unit/SymfonyMailerTest.php`(変換/送信/不正 DSN/From 空/FailoverTransport 7 tests・**570 tests / 2884 assertions 全緑・PHPStan 0**) |
| **M55** | ドキュメント整備(guide 利用ガイド 09 章追記・README・CHANGELOG・UPGRADING・`DocClassDescriptions`・`doc/build-guide --strict` + `doc/class-list` 再ビルド) | ✅ 完了(2026-12-21): guide 09 章「SymfonyMailer — 本番用の送信」セクション追加(config DSN 例/failover・契約不変・http-client 要否)・README 機能行+要件行・CHANGELOG Added・UPGRADING 新節・`DocClassDescriptions.php` へ `SymfonyMailer` 説明追記・`doc/build-guide --strict` + `doc/class-list` 再ビルド(19 ページ/27 名前空間) |

推奨着手順: **M54 → M55**。
