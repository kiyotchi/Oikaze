# ビューと Tailwind

## レンダリング
コントローラから `return $this->render('index', ['name' => $name]);` … `views/site/index.php` を探す。
layout は Application `'layout' => 'main'`(モジュール単位でも上書き可)。

## Tailwind ビルド
`assets/AppAsset.php`(`tailwindEntry = 'css/app.css'`)を宣言し:
```bash
bin/oikaze asset/build --bundle=App\\assets\\AppAsset
```
ビルド済み CSS は `runtime/assets/` にハッシュ付きで配信(`AssetsMiddleware`)。

## ウィジェット(M24)
```php
<?= \Oikaze\View\ActiveForm::begin('/messages/create', ['csrf' => $csrf]) ?>
<?= $form->field($item, 'title')->textInput() ?>
<?= \Oikaze\View\ActiveForm::end() ?>

\Oikaze\View\GridView / ListView / DetailView / Breadcrumbs / LinkPager / Pjax
```

## HTML ヘルパ
`Html::input()/label()/tag()/csrfField()/firstError()` — エスケープは自動、属性は `['required' => true]` 形式。

## 関連
Bootstrap 相当の部品は持たない(Tailwind プリセットのみ)。
