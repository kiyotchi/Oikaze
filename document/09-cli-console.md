# 09. CLI コンソール（PSR 標準寄りの実装）

## 目的
`bin/oikaze` 起動の CLI アプリケーション。Symfony Console を参考にしつつ
フレームワーク内で完結する独立実装とする（「PSF標準」= FIG 系の標準的な設計に倣う）。

## Console Application
```php
namespace Oikaze\Console;

class Application extends \Oikaze\Base\Module {
    public function run(): int;         // exitコード
    public function resolve(\StdArgv $args): Command;  // routing相当
    public function controllerNamespace = 'Oikaze\\app\\commands';
}
```

## Command
```php
abstract class Command extends Component {
    public abstract function getName(): string;       // "db/migrate", "worker/run"
    public function describe(string ...): static;     // help用
    /** @return ArgDefinition[] */
    public function arguments(): array;
    /** @return OptDefinition[] */
    public function options(): array;
    public function execute(Input $input, Output $output): int;
}
```
- `Input` / `Output` は PSR-10 風（実質 Symfony Console の軽量版）:
  - `arg<string>('name')`, `opt('-h|--help')` による宣言
  - `--verbose -v`, `--quiet -q` 標準
- コントローラと同様に DI解決し、`execute()` の引数にサービス注入も許可する。

## 内蔵コマンド（初回から揃える）
- `serve` （組込サーバ `php -S 0.0.0.0:8080 router.php` + 環境変数）
- `db/migrate`, `db/create`, `db/drop`
- `queue/listen`, `queue/run`
- `asset/build` (Tailwind build)
- `cache/flush`
- `user/create` （管理CLIユーザー作成）
- `soyokaze <generator> [オプション]` （11-soyokaze.md で定義）

## 標準規約
- コマンド名 = `domain/verb` スラッシュ区切り
- 全コマンド `--help` 実装必須
- exit コード: 0 成功・1 汎用・2 設定エラー（doc: 13-error-logging と合意）
- ターミナル出力は ANSI color optional、width 自動検出

## Console 補助ヘルパ・オプションメタデータ（M28）

`Oikaze\Console\Command` 基底に標準的な対話/整形ヘルパを追加:

```php
$this->ask('App name', 'my-app');          // ?string (非対話環境では既定値)
$this->confirm('Drop the database?', false); // y/yes/1 → true
$this->choice('Driver', ['mysql', 'sqlite', 'pgsql'], 0); // 番号 or 文字列、検証付き
$this->info('...');                        // STDOUT
$this->warn('...');  $this->error('...');  // STDERR
$this->table($rows, $headers);             // ASCII 表整形（Command::formatTable() 静的版も）
$bar = $this->progress($total);            // Oikaze\Console\ProgressBar（advance/finish）
```

- 出力先は `stdout()` / `stderr()`、入力は `readLine()`（protected・テストで上書き可能）。
  非対話/EOF 時は `ask`/`confirm`/`choice` が既定値を返す（CI で固まらない）。
- `--help` は `Command::options(): array<string, string>`（オプション => 説明）を
  ヘッダの下に一覧表示（`Application::commandHeader`、ja/en は `cli.optionsHeader`）。

## Scheduler（M28）

`bin/oikaze schedule/run --file=schedule.php` — アプリ側の定義ファイルを読み込み、
cron 式に一致するタスクのみ実行する（多重実行は `schedule_lock` テーブルで防止・1時間で自動解除）。

```php
// schedule.php
return static function (Oikaze\Queue\Scheduler $s): void {
    $s->call('cache-cleanup', '0 3 * * *', fn () => app()->cleanup());
    $s->job('refresh-report', '0 * * * *', new RefreshReportJob(), queue: 'default'); // 毎時
};
```

`Oikaze\Queue\CronExpression::from(expr)->matches(DateTimeInterface)` は
5 フィールド（分 時 日 月 曜日、0=日曜）の `*` / `,` / `-` / `/`（ステップ）を解析し、
日・曜日の両方指定時は vixie-cron 流の OR 判定。`Scheduler::run(?DateTimeInterface $at = null)`
は一致タスクのみ実行し、実行したタスク名の一覧を返す。

## CLI DX(M40 実装済み)

```bash
bin/oikaze route/list [--namespace=app\controllers] [--components=config.php] [--json]
bin/oikaze migrate:fresh --confirm [--path=app/migrations]
bin/oikaze db/seed [--path=app/seeds --class=DatabaseSeeder]
bin/oikaze soyokaze seed|job|middleware|command --name=... [--out=app --namespace=App]
```

- `route/list`: コントローラ(ps r-4 ディレクトリ走査＋ action 反射)・pathPrefixes・rules・classMap・
  `public/*.php` 静的テンプレート・SPA フォールバック状態を表形式または `--json` で出力
  ※コントローラ走査は最寄り composer.json の `autoload`/`autoload-dev` psr-4 を解決、
  読み込めないクラスは行のみ掲載。
- `migrate:fresh`: 履歴テーブル以外の全テーブル DROP → `DELETE FROM migration` → migrations 再適用
  (`--confirm` なしは拒否)。SQLite も含めて実テスト済み。
- `db/seed`: `app/seeds/` 内の seeder を読み込み、`DatabaseSeeder`(`Oikaze\Db\Seeder` 基底:
  `insert/batchInsert/truncate/call([Class::class])`)を順次実行。
- `soyokaze seed --name=demo-widgets`: `seeds/DatabaseSeeder.php`(初回のみ)+ `DemoWidgetsSeeder.php` 雛形。
  `soyokaze job/middleware/command` も `jobs/`・`middleware/`・`commands/` に雛形生成
  (job は `JobInterface`、middleware は PSR-15、command は `name()`/`options()` 付き。`--force` で上書き)。

## 実装タスク
- [ ] Application + routing + exit code 管理
- [ ] Command 定義（args/options/help）+ Input/Output
- [ ] serve コマンド（組み込みサーバ + router.php パターン）
- [ ] db/migrate (05と合流)
- [ ] cache/flush, asset/build, user/create

## 受け入れ条件
- `bin/oikaze list` で一覧、`bin/oikaze help <cmd>` でヘルプが出る
- `bin/oikaze serve` でブラウザ実行確認ができる

## メンテナンスモード(M44 実装済み)

```bash
bin/oikaze down --message="Deploying..." --retry=300 --secret=my-secret-2026
bin/oikaze up
```

- `Web\Application` は起動時に `MaintenanceModeMiddleware` をミドルウェア**先頭**へ自動追加
  (`'maintenance' => false` で無効、`'maintenance' => ['downFile' => ..., 'secret' => ...]` で設定)。
- down 中は全リクエストが 503: HTML は簡易ページ、JSON(Accept 判定)は Problem Details。
  `Retry-After` とメッセージ付き `X-Oikaze-Message` ヘッダ付き。
- バイパス: `--secret=xyz` 指定時は `GET /xyz` がクッキー `oikaze_maintenance_secret=xyz` を想定。
  クッキー一致で通常表示。
- down ファイルは `runtime/down`(JSON: message/retry/down_at)。`MaintenanceModeMiddleware::setDown()` /
  `setUp()` がライフサイクル API。
