# Oikaze\Web\Session

> 自動生成: `bin/oikaze doc/class-list`

| 名前 | 種類 | 概要 |
|---|---|---|
| ArraySession | class | In-memory session store for tests and CLI usage; no PHP session involved |
| DbSession | class | Database-backed PHP session storage |
| FileSession | class | File-backed PHP session storage (one file per session in the given dir) |
| FlashTrait | trait | Flash message storage shared by SessionStoreInterface implementations (M23) |
| Session | class | PHP-session wrapper with a pluggable {@see \SessionHandlerInterface} (DbSession / FileSession / …). Cookies are SameSite=Lax, strict mode on |
| SessionStoreInterface | interface | Session-like storage used by the framework (backed by PHP sessions, files, arrays or the DB) |
