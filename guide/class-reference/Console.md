# Oikaze\Console

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [Application](./Application.md) | class | Minimal console application: resolves a command name to a command class and runs it. Exit codes: 0 = ok, 1 = general failure, 2 = usage error |
| [AssetBuildCommand](./AssetBuildCommand.md) | command | `asset/build`: compiles asset bundles (incl. Tailwind) without serving |
| [CacheFlushCommand](./CacheFlushCommand.md) | command | `cache/flush`: removes cached files from a directory |
| [Command](./Command.md) | abstract class | Base class for console commands |
| [DbCreateCommand](./DbCreateCommand.md) | command | `db/create` / `db/drop`: database-level helpers |
| [DbDropCommand](./DbDropCommand.md) | command | `db/drop`: removes the database (SQLite file / MySQL database) |
| [DbSeedCommand](./DbSeedCommand.md) | command | `db/seed`: runs app/seeds/DatabaseSeeder.php (or --class=...) |
| [DocBuildGuideCommand](./DocBuildGuideCommand.md) | command | `doc/build-guide`: builds the `guide/` HTML manual from Markdown sources in `guide/src/` (M48). Dependency-free: an internal MD converter covers the documented subset (headings, paragraphs, lists, fenced code, tables, links, emphasis, inline code). The generated HTML uses a shared template (sidebar TOC, prev/next nav, breadcrumbs) with relative links so it can be read via file:// or php -S. Rebuilds are deterministic |
| [DocClassListCommand](./DocClassListCommand.md) | command | `doc/class-list`: generates the class reference (M50) — an HTML page per Oikaze namespace (public methods / properties / constants + PHPDoc summary), written through the guide builder's shared template |
| [MaintenanceCommand](./MaintenanceCommand.md) | command | `down`: puts the application into maintenance mode by writing the `runtime/down` file consumed by MaintenanceModeMiddleware (M44) |
| [MaintenanceUpCommand](./MaintenanceUpCommand.md) | command | `up`: leaves maintenance mode by removing the down-file (M44) |
| [MigrateCommand](./MigrateCommand.md) | command | `db/migrate`: applies (or rolls back) migrations (M87): `--up=N` applies only N pending, `--down=N` rolls back N, `--history` prints applied/pending versions |
| [MigrateCreateCommand](./MigrateCreateCommand.md) | command | `migrate/create`: generates a migration skeleton in the migrations directory (M87). Same template/rules as `soyokaze migration`: `migrations/M<12-digit-version>_<name>.php`, class name == file name |
| [MigrateFreshCommand](./MigrateFreshCommand.md) | command | `migrate:fresh`: drops every table (except the migration history) and re-applies all migrations — the clean-database workflow |
| [NewCommand](./NewCommand.md) | command | `new <path>`: generates a production-shaped application skeleton: |
| [ProgressBar](./ProgressBar.md) | class | Simple text progress bar (M28): |
| [QueueListenCommand](./QueueListenCommand.md) | command | `queue/listen`: long-running worker |
| [QueuePruneCommand](./QueuePruneCommand.md) | command | `queue/prune`: removes old done/failed rows |
| [QueueRetryCommand](./QueueRetryCommand.md) | command | `queue/retry`: re-enqueues failed jobs |
| [QueueRunCommand](./QueueRunCommand.md) | command | `queue/run`: processes a single job and exits |
| [RbacGrantCommand](./RbacGrantCommand.md) | command | `rbac/grant`: grants a permission/role item to a role or user (M86) |
| [RbacInitCommand](./RbacInitCommand.md) | command | `rbac/init`: creates the RBAC tables (M20) |
| [RouteListCommand](./RouteListCommand.md) | command | `route/list`: prints the resolved URL map of an application — convention-based controller routes (scanned from the psr-4 directory), UrlResolver `pathPrefixes` / `rules` / `classMap`, static templates and the SPA fallback state |
| [ScheduleRunCommand](./ScheduleRunCommand.md) | command | `schedule/run`: executes the tasks of the app-side schedule definition whose cron expression matches now (M28) |
| [ServeCommand](./ServeCommand.md) | command | `serve`: runs PHP's built-in server with the project's router.php |
| [SoyokazeCommand](./SoyokazeCommand.md) | command | `soyokaze <generator>` — code generation subcommand |
| [UserCreateCommand](./UserCreateCommand.md) | command | `user/create`: creates a login user in the `users` table (name / email / password_hash / auth_key / created_at columns) |
