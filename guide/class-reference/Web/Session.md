# Oikaze\Web\Session

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [ArraySession](./Session/ArraySession.md) | class | In-memory session store for tests and CLI usage; no PHP session involved |
| [DbSession](./Session/DbSession.md) | class | Database-backed PHP session storage |
| [FileSession](./Session/FileSession.md) | class | File-backed PHP session storage (one file per session in the given dir) |
| [FlashTrait](./Session/FlashTrait.md) | trait | Flash message storage shared by SessionStoreInterface implementations (M23) |
| [Session](./Session/Session.md) | class | PHP-session wrapper with a pluggable {@see \SessionHandlerInterface} (DbSession / FileSession / …). Cookies are SameSite=Lax, strict mode on |
| [SessionStoreInterface](./Session/SessionStoreInterface.md) | interface | Session-like storage used by the framework (backed by PHP sessions, files, arrays or the DB) |
