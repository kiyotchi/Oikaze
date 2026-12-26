# class Oikaze\Db\Connection

PDO-based database connection with driver-aware quoting, lazy connect and nested transactions (outer transaction = BEGIN, inner = SAVEPOINT)

```php
Connection extends Component
```

```php
namespace Oikaze\Db;
```

## プロパティ

| プロパティ | 概要 |
|---|---|

| `$cache: ?Oikaze\Cache\Cache` | optional cache component used by Query::cache() and schema caching (M19) |
| `$charset: string` |  |
| `$dsn: string` |  |
| `$password: string` |  |
| `$pdoAttributes: array` |  |
| `$schemaCacheDuration: int` | > 0 = cache introspected TableSchema objects for that many seconds via $cache (0 = disabled) |
| `$tablePrefix: string` | prepended to `{{%name}}` table references in quoteTableName() (M27, optional) |
| `$username: string` |  |
## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(array $config = …)` | PDO 接続(dsn/user/pass)。実機接続は遅延作成 |
| `->createCommand() : Oikaze\Db\Command` | SQL 実行用の `Command` を生成する |
| `->createQuery() : Oikaze\Db\Query` | フluent な SELECT クエリ(Query)を生成する |
| `->getCache() : ?Oikaze\Cache\Cache` | — |
| `->getDriverName() : string` | — |
| `->getPdo() : PDO` | — |
| `->getQueryCount() : int` | 実行済みステートメント数(テスト/ツールバー用)(M18) |
| `->getQueryTime() : float` | SQL 累計実行時間(秒)(M42) |
| `Connection::getQuotePair(string $driver) : array` | — |
| `->getSchema() : Oikaze\Db\Schema` | ドライバ対応の Schema(メタデータ)を返す(M27) |
| `->quoteColumnName(string $name) : string` | — |
| `->quoteTableName(string $name) : string` | テーブル名をドライバ規則でクオート({{%t}} の prefix 対応) |
| `->recordQuery() : void` | — |
| `->recordQueryDone() : void` | — |
| `->resetQueryCount() : void` | — |
| `->resetQueryStats() : void` | クエリ数/時間のカウンタをリセットする(M42) |
| `->transaction(Closure $callback) : mixed` | コールバックをトランザクションでラップ(ネスト時は SAVEPOINT) |
