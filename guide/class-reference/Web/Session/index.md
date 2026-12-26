# Oikaze\Web\Session

> 自動生成: `bin/oikaze doc/class-list`(クラス単位の詳細は各リンク先)

| 名前 | 種類 | 概要 |
|---|---|---|
| [ArraySession](./Web/Session/ArraySession.md) | class | In-memory session store for tests and CLI usage; no PHP session involved |
| [DbSession](./Web/Session/DbSession.md) | class | Database-backed PHP session storage |
| [FileSession](./Web/Session/FileSession.md) | class | File-backed PHP session storage (one file per session in the given dir) |
| [FlashTrait](./Web/Session/FlashTrait.md) | trait | Flash message storage shared by SessionStoreInterface implementations (M23) |
| [Session](./Web/Session/Session.md) | class | PHP-session wrapper with a pluggable {@see \SessionHandlerInterface} (DbSession / FileSession / …). Cookies are SameSite=Lax, strict mode on |
| [SessionStoreInterface](./Web/Session/SessionStoreInterface.md) | interface | Session-like storage used by the framework (backed by PHP sessions, files, arrays or the DB) |
