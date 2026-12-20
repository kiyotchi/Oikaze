# インストールと設定

## 前提
- PHP 8.2+(8.4 推奨)・Composer・Node/Tailwind(ビュー CSS をビルドするときのみ)。
- DB なしでも動作可能(SQLite を最初の選択に)。

## 取得と初期化
```bash
bin/oikaze new MyApp --spa        # 雛形生成(PSR-4 を最寄り composer.json へ追記)
cd MyApp && composer dump-autoload
bin/oikaze db/migrate             # app/migrations/*.php を適用
bin/oikaze serve                  # http://localhost:8080
```

## 設定の入口(2 つだけ)

### 1. `.env`(環境値)
```dotenv
OIKAZE_DEBUG=true                 # デバッグページ/Debug Toolbar の有効化
OIKAZE_DB_DSN=sqlite:app.sqlite   # --config 省略時の DB 接続(OIKAZE_DB_USER/PASS 併用)
OIKAZE_LANG=ja                    # メッセージ・Formatter のロケール
OIKAZE_APP_NAME=MyApp             # アプリ名(コンソール/ページタイトル)
```

### 2. フロントコントローラ(`index.php`)
```php
$app = new Oikaze\Web\Application('App\\controllers', config: [
    'viewPath' => __DIR__ . '/views',
    'middlewares' => [
        Oikaze\Web\SessionMiddleware::class,
        Oikaze\Web\CsrfMiddleware::class,
    ],
    'components' => [                                   // DI コンテナ定義
        Oikaze\Web\Session\Session::class => ['class' => Oikaze\Web\Session\Session::class, 'name' => 'SESSID'],
        Oikaze\Db\Connection::class => new Oikaze\Db\Connection(['dsn' => 'sqlite:app.sqlite']),
    ],
]);
$app->run();
```

コンポーネントは `['class' => Class::class, プロパティ => 値]`(Yii2 型)/インスタンスのどちらでも可。
追加の配線キー: `'layout'`・`'debug'`・`'spa'`(M32)・`'maintenance'`(M44)。

## 関連
- CLI 全一覧: [CLI コマンド](12-cli-commands.md) /
  クラス: `Oikaze\Web\Application`、`Oikaze\Support\Env`
