# 01. コアとDIコンテナ（PSR-11）

## 目的
Component 基盤、DI コンテナ、イベント、ロガー、キャッシュの基盤を実装する。

## Component
```php
namespace Oikaze\Base;

abstract class Component {
    public function __get(string $name): mixed;          // behavior / component プロキシ
    public function set(string $name, mixed $value): static;  // フォーマッタ対応 setter
    public function behaviors(): array;                    // PSR-14 listener 登録もここで
    public function on(string $event, callable $handler): static;
    public function trigger(object $event): static;
}
```

- プロパティ setter パターン: `setXxx()` メソッドがあれば呼ぶ（ Yii2 の configurator と同じ ）。
- イベント名は PSR-14 の「イベントオブジェクト」で統一し、文字列イベントは薄いラッパで PSR-14 に変換。

## DI コンテナ（PSR-11）
```php
namespace Oikaze\Di;

class Container implements Psr\Container\ContainerInterface {
    public function set(string $id, mixed $definition): void;   // クラス名/定義配列/closure
    public function get(string $id): mixed;
    public function create(string $class, array $params = []): object; // 非singleton生成
    public function resolveDependencies(\ReflectionClass $rc, array $params): object;
}
```

- コンストラクタ自動解決：リフレクションで型付き引数をコンテナから解決。
- 配列定義は Yii2 互換: `['class' => X::class, 'prop' => value, 'on eventName' => handler, 'as behavior' => def]`。
- 循環参照検出：解決スタックで同一クラスを連続検出したら例外。

## イベント（PSR-14）— M22 実装済み
- `Oikaze\Events\EventDispatcher implements Psr\EventDispatcher\EventDispatcherInterface`
  - `listen(string $eventClass, callable $listener, int $priority = 0): void`（親クラス・インターフェースも一致）
  - `dispatch(object $event): object` — 優先度降順＋登録順、`StoppableEventInterface` 停止を検知して打ち切り
  - `hasListeners(string $eventClass): bool`
- `Oikaze\Events\Event` は `StoppableEventInterface` を実装（`stopPropagation()` / `isPropagationStopped()`）。
  `Component::trigger()` はローカルリスナーを順に呼び、停止イベントで途中終了する（既存互換）。
- Application コンテナに `EventDispatcher::class` を登録（`$app->events`）。`Application::handle()` は
  `RequestEvent`（リクエスト差し替え可）→ 例外時 `ExceptionEvent`（`$response` 設定で ErrorHandler を上書き可）→
  `ResponseEvent`（レスポンス差し替え可）を dispatch する。`Auth\User` は `AuthEvent`（login/logout）を発火。

## Behaviors — M22 実装済み
- `Oikaze\Base\Behavior`: `$owner`、`events(): array`（イベント名 => メソッド名 | callable）、`attach()` / `detach()`、
  `canGetProperty()` / `canSetProperty()` / `hasMethod()`。
- `Component`: `behaviors()` フック（遅延 attach。リスト形式はクラス名から名前導出）、`attachBehavior()`（クラス名・
  設定配列 `['class' => ..., ...]`・インスタンス）、`detachBehavior()`、`detachAllBehaviors()`、`ensureBehaviors()`、
  `getBehavior()`、`hasBehavior()`。`__get` / `__set` / `__isset` / `__call` で behavior へ委譲。
  設定配列の `'as name' => [...]` と `'on event' => callable` に対応。
- `Oikaze\Behaviors\`:
  - `TimestampBehavior` — `created_at` / `updated_at` を insert/update 時に設定（format・値コールバック可）
  - `SluggableBehavior` — `sourceAttribute` から `attribute` へスラッグ生成、`ensureUnique` で `-2/-3...`
  - `BlameableBehavior` — `created_by` / `updated_by` にユーザー ID（固定値・コールバック・`Auth\User`）
- `ActiveRecord` はコンストラクタで `ensureBehaviors()` を呼び、モデルの `behaviors()` 宣言を適用する。

## ロガー（PSR-3）
- `Oikaze\Log\Logger`（memory/file ドライバ内蔵）＋ ルーティング（ Yii2 の log router 相当、まずは file ドライバ1本＋ `LoggerInterface` 受け入れだけにする）。

## キャッシュ（PSR-6/16）— M19 実装済み
- `src/Cache/`: PSR-6 プール `FileCache`（既定: `runtime/cache`）・`ArrayCache`・`DbCache`（`cache_item` テーブル）・
  `ApcuCache`（ext-apcu）、PSR-16 アダプタ `SimpleCacheAdapter`、Yii2 ライクなファサード `Cache`
  （`getOrSet(key, callable, ttl)`、`get/set/has/delete/flush`、ヒット/ミスカウンタ）。
- `CacheItem` / `CacheKey`（予約文字 `{}()/\@:` ガード）、`InvalidArgumentException`（PSR-6/16 両対応）。
- TTL 規約: `null` = 無期限、`int > 0` = 秒、`int <= 0` = 保存しない（PSR-16 準拠）、`DateInterval` 可。
- `Application` が `Cache::class` を既定登録し、`$app->cache` で参照可能。登録済み `Connection` へ自動で紐付け。
- クエリキャッシュ: `$query->cache(60)`（`Query` / `ActiveQuery`、all/one/scalar/column/count）。
  `cache(null)` / 負数で無効、`cache(0)` で無期限、文字列は秒数または strtotime 記述。
- スキーマキャッシュ: `$connection->schemaCacheDuration = 60` で `TableSchema` をキャッシュ。

## 実装タスク
- [ ] Component クラス（getter/setter 疑似プロパティ、behaviors）
- [ ] Container（反射解決、配列定義、`on/as` 構文）
- [ ] EventDispatcher 統合
- [ ] Logger（PSR-3, ファイルドライバ）
- [ ] Cache（File/Memory）
- [ ] 例外階層 `Oikaze\Base\Exception` 配下: `InvalidConfigException`, `UnknownPropertyException`, `InvalidCallException`, `InvalidRouteException`, `NotFoundException`(PSR-11準拠)

## 受け入れ条件
- コンテナ経由の依存解決がテストで確認できる
- `Component::on()/trigger()` が PSR-14 ディスパッチャに正しく委譲される
