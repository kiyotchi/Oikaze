# Oikaze\Log

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [DbTarget](./Log/DbTarget.md) | class | Database target: appends log entries to a `log` table (M28). The table is created lazily by ensureTable(); on any DB failure the entry degrades to error_log() so logging itself never breaks the request |
| [FileTarget](./Log/FileTarget.md) | class | File target with size- or date-based rotation (M28) |
| [Logger](./Log/Logger.md) | class | Multi-target PSR-3 logger (M28). Entries are dispatched to every {@see TargetInterface} that accepts the level/category; the legacy "single file path" constructor keeps working |
| [StreamTarget](./Log/StreamTarget.md) | class | Stream target: writes to any PHP stream (php://stdout, php://stderr, ...) opened lazily on first write. Levels/except filtering matches FileTarget |
| [TargetInterface](./Log/TargetInterface.md) | interface | A logger target receives accepted entries from {@see \Oikaze\Log\Logger} (M28). Implement this to add custom destinations |
