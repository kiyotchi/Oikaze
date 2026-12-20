# Security Policy

## Supported Versions

| Version | Supported |
|---|---|
| 1.x     | ✅        |

## Reporting a Vulnerability

脆弱性を発見した場合は、**公開 Issue を立てずに** GitHub の Security Advisories
（`https://github.com/kiyotchi/Oikaze/security/advisories/new`）から非公開で報告してください。

- 48 時間以内に受領を返信します。
- 影響評価後、修正リリースに向けた調整（CVE 発行を含む）を行います。
- 悪用可能なタイミングがある重大な脆弱性は、リリースと同時にアドバイザリを公開します。

## Scope

`oikaze/oikaze` フレームワーク本体（`src/`、`bin/`、`templates/`、`assets/spa/`）を対象とします。
`example/`・`Oikaze-docker/` は開発用サンプルのため対象外です。

## Disclosure Timeline

1. 受領（48 時間以内）
2. トリアージと影響評価
3. 修正（セキュリティリリース、SemVer に従い patch/minor）
4. アドバイザリ公開・報告者クレジット
