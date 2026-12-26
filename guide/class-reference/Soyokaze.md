# Oikaze\Soyokaze

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [ApiGenerator](./Soyokaze/ApiGenerator.md) | class | Generates a REST API stack for an existing ActiveRecord model: controller (JSON + REST verbs), output resource whitelist, and OpenAPI 3.1 spec + docs endpoint |
| [AuthGenerator](./Soyokaze/AuthGenerator.md) | class | Auth scaffolding: users/session migration, identity model, AuthController (login/logout) and the login view |
| [ControllerGenerator](./Soyokaze/ControllerGenerator.md) | class | `soyokaze controller`: generates a standalone controller with the listed actions. Actions follow the standard CRUD conventions (view/create for existing models are opt-in via --model, else a render stub is emitted) |
| [CrudGenerator](./Soyokaze/CrudGenerator.md) | class | Generates a CRUD controller + views for an existing ActiveRecord model: index (list), view, create (form/POST), delete (POST with bound id) |
| [DocClassDescriptions](./Soyokaze/DocClassDescriptions.md) | class | Curated Japanese descriptions for the commonly used public API (M50 拡張). Key: `ClassShort::member` (member = method or $prop) or `ClassShort::` for the class itself. `summary()` resolution order: PHPDoc → curated → '' |
| [DocClassList](./Soyokaze/DocClassList.md) | class | Class reference generator (M50): reflection scan of the Oikaze namespaces under src/, rendered to HTML per namespace through the guide builder. `@internal` on a class or member hides it |
| [FileDiff](./Soyokaze/FileDiff.md) | class | Unified diff of GeneratedFile contents against the files on disk (M47): used by the Soyokaze Web UI dry-run preview to show what `apply()` would add or change before anything is written |
| [FormGenerator](./Soyokaze/FormGenerator.md) | class | `soyokaze form`: generates a standalone FormModel `views/{plural}/form.php` for an existing ActiveRecord model (mirrors the model's rules()) |
| [GeneratedCode](./Soyokaze/GeneratedCode.md) | trait | Templates carry a generation marker so that files can be overwritten later on |
| [GeneratedFile](./Soyokaze/GeneratedFile.md) | class | A file produced by a Soyokaze generator |
| [GeneratorHub](./Soyokaze/GeneratorHub.md) | class | Soyokaze UI 用のジェネレータ実行ハブ。 |
| [MakeGenerator](./Soyokaze/MakeGenerator.md) | class | `soyokaze seed\|job\|middleware\|command`: small class skeletons (M40, DB-less) |
| [MigrationGenerator](./Soyokaze/MigrationGenerator.md) | class | `soyokaze migration`: generates a migration skeleton at `migrations/M<12-digit-version>_<name>.php` (M27). Edit the up()/down() bodies; the file can be renamed only before it has been applied |
| [ModelGenerator](./Soyokaze/ModelGenerator.md) | class | Generates an ActiveRecord model class from a database table, including rules() derived from the schema |
| [ModuleGenerator](./Soyokaze/ModuleGenerator.md) | class | `soyokaze module` / `new --module`: generates a Module skeleton (Module class, DefaultController, view, layout) for M25 modules |
| [OpenApiGenerator](./Soyokaze/OpenApiGenerator.md) | class | Produces an OpenAPI 3.1 YAML description for a generated REST API |
| [Relations](./Soyokaze/Relations.md) | class | FK → model resolution shared by the model / CRUD generators (M10) |
| [SpaGenerator](./Soyokaze/SpaGenerator.md) | class | `soyokaze spa` / `new --spa`: generates the SPA scaffold that runs on the M32/M33 server + runtime foundation (M34): |
| [TemplateLoader](./Soyokaze/TemplateLoader.md) | class | Template resolution + rendering for the Soyokaze generators |
| [UiAccess](./Soyokaze/UiAccess.md) | class | Soyokaze UI（/soyokaze）へのアクセス制御。 |
| [UiController](./Soyokaze/UiController.md) | class | Soyokaze Web UI（Gii 相当）。classMap で 'soyokaze' → このコントローラを設定して使用する。 |
| [ViewGenerator](./Soyokaze/ViewGenerator.md) | class | `soyokaze view`: generates a template file for an existing controller+action. The action need not exist — the view is placed at {viewsDir}/{controllerId}/{viewName}.php so a future action renders it |
