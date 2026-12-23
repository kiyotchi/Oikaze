# Soyokaze ジェネレータ(Gii 相当)

```bash
bin/oikaze soyokaze model --table=users [--i18n --no-relations]
bin/oikaze soyokaze crud --model=App\\models\\User [--basic --soft-deletes]
bin/oikaze soyokaze api --model=App\\models\\User --prefix=/api/v1   # + OpenAPI 3.1 yaml
bin/oikaze soyokaze auth [--with-password-reset --with-email-verification --with-two-factor]
bin/oikaze soyokaze form / view / controller
bin/oikaze soyokaze module --id=admin
bin/oikaze soyokaze spa [--preset=vite]
bin/oikaze soyokaze migration --name=create_widgets
bin/oikaze soyokaze seed/job/middleware/command --name=...
```

- 出力は `@generated` ヘッダ付き。`--force` で上書き、既存は SKIP 表示。
  再生成すると手書き差分は失われる点に注意(`--force` 指定時のみ上書き)。
- 生成 CRUD コントローラ(M9 以降)には GridView セル編集モーダルの
  `actionUpdate`(使用するのは `columns()` に `'editOnGrid' => true` を足した列のみ)と
  `Oikaze\Web\GridEditTrait` が同梱される(利用ガイド 03 章「GridView セル編集モーダル」参照)。
- テンプレートは `templates/soyokaze/**/*.tpl`。アプリ側 `templates/` で上書き可能(M11)。
- 生成ビューは `Oikaze\Helpers\Html`(タグ/フォーム/エラー表示)と `Oikaze\Helpers\Url`
  (送信先・遷移リンク・削除フォームの URL 構築)を使用(M66/M70 拡張)。テンプレートの
  `%LBL_*%` ラベル置換は置換先の文脈(PHP 式の引数か HTML 本文か)で自動的に
  翻訳ラベルの式/本文が選択される。
- FK 列はリレーション列として `['attribute' => 'category_id', 'value' => 'category.name',
  'filter' => 'select', ...]` 形式(ドットパス表示・M71)で出力され、
  `actionIndex` に対応する `with()` の eager load が同梱される。旧構文
  (`'relation'`/`'relationLabel'`)からの変更点は利用ガイド 03 章「リレーション列」参照。
- 生成したクラスは `composer dump-autoload` を実行してから使用。
- Web UI: `bin/oikaze serve` 後 `/soyokaze`(M12 — dry-run に統一 diff プレビュー、M47)。
