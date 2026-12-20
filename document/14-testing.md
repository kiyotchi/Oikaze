# 14. テスト・品質方針

## 目的
フレームワーク自体の品質と、生成コードの品質を担保する。

## ツール
- PHPUnit 10+ （単体テスト中心）
- PHPStan level 8（src/ と生成テンプレートの雛形）
- `phpcbf` ではなく `.editorconfig` + php-cs-fixer（PSR-12 準拠）

## テスト構成
```
tests/
├─ unit/         # 各コンポーネント（Container, Inflector, Validator, ...）
├─ functional/   # Web全体（Request投入→Response検証）
├─ console/      # CLIコマンド実行結果
└─ sqlite-fixtures/  # テーブル定義
```
- DB テストは SQLite を標準とし、MySQL 固有の分岐は `@requires pdo_mysql` で絞る。
- functional テストは MockHandler によるパイプライン投入＋`serve` E2E の 2 系統。

## CI 設計（後追い可）
- GitHub Actions: PHP 8.2 / 8.3 / 8.5 matrix × phpunit, phpstan
- Soyokaze が生成するコードもテスト生成可能に（テンプレート側にテスト雛形を含める）

## 実装タスク
- [ ] phpunit.xml, phpstan.neon 準備
- [ ] Container / Inflector / UrlManager / Validator の初期テスト群
- [ ] functional テスト用 MockHandler
- [ ] php-cs-fixer 設定

## 受け入れ条件
- `composer test` で全テスト通過、`composer analyse` で level 8 が通る

## Testing 支持(M41 実装済み)

`Oikaze\Testing\TestCase`(PHPUnit TestCase 拡張):

```php
final class MyTest extends \Oikaze\Testing\TestCase
{
    protected function setUp(): void
    {
        $this->useDb(new Connection(['dsn' => 'sqlite:' . $f]));
        (new Migrator($this->connection, 'migrations/'))->up();
        $this->runApp(['middlewares' => [SessionMiddleware::class, CsrfMiddleware::class]], 'App\\controllers');
    }

    public function testFlow(): void
    {
        $this->actingAs($identity);            // Auth\User ＋ Session を注入(後続リクエストがログイン状態)
        $this->post('/messages/create', ['title' => 'x']);
        $this->assertStatus($response, 201);
        $this->assertSee($response, '保存しました');
        $this->assertSeeInOrder($response, ['A', 'B']);
        $this->assertJsonPath($response, 'items.0.title', 'x');
        $this->assertDatabaseHas('messages', ['title' => 'x']);
        $this->assertDatabaseMissing(...); $this->assertDatabaseCount('messages', 3);
    }
}
```

- HTTP: `get/post/put/patch/delete`(form body)、`postJson/putJson`(raw body ＋ parsed body 両方)。
- Fake: `fakeMail()`(`assertSentTo/assertSubjectContains/assertBodyContains/assertNothingSent`)、
  `fakeQueue()`(`assertPushed(Class, filter, times)/assertNothingPushed/jobsOf`)。
- `swap(Service::class, $instance)` — コンテナ差し替え(tearDown で復元)。
- 既約: `runApp()` は既定で `Session::class` に `ArraySession` を登録(ユーザー config で上書き可)。
