<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Nyholm\Psr7\Response;
use Oikaze\Base\HttpException;
use Oikaze\Base\InvalidConfigException;
use Oikaze\Db\ActiveRecord;
use Oikaze\Db\StaleObjectException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GridView セル編集モーダル(M62)の保存処理 — `POST {route}/update` の本体。
 *
 * 使い方(生成コードは templates/soyokaze/crud/controller.tpl と同じ形):
 *
 *   final class MessagesController extends Controller
 *   {
 *       use GridEditTrait;
 *
 *       public function actionUpdate(?ServerRequestInterface $request = null): ResponseInterface
 *       {
 *           $response = $this->gridEditUpdate($request, self::MODEL, $this->gridEditAttributes());
 *           return $response ?? $this->redirect(self::ROUTE);
 *       }
 *   }
 *
 * 契約(詳細は document/27-grid-edit-plan.md):
 * - POST 専用。GET/HEAD 等は HttpException(405)。
 * - CSRF はパイプライン上の CsrfMiddleware が検証する前提(本 trait は再検査しない。
 *   CsrfMiddleware 無しの構成で使わないこと)。
 * - 保存対象属性は $allowedAttributes のホワイトリストで絞る
 *   (マスアサインメント対策。生成コードは `columns()` の editOnGrid 属性一覧を渡す)。
 * - ボディは plain (`{attribute}=value`) または nested (`{FormName}[{attribute}]=value`)
 *   の両形態を受け取る(ActiveForm と同一の plain 規約)。
 * - 保存は当該レコードの dirty UPDATE のみ。応答は JSON
 *   (200 `{ok, id, attribute, value}` / 400 / 404 / 409(楽観ロック) / 422 `{ok, errors}`)。
 */
trait GridEditTrait
{
    /**
     * 編集モーダルからの保存を処理する。モーダル保存でなければ null
     * (呼び出し側は通常フローへ戻る)。
     *
     * @param class-string<ActiveRecord>|null $modelClass ActiveRecord 子クラスの class-string
     * @param list<string> $allowedAttributes 保存を許可する属性(ホワイトリスト)
     */
    protected function gridEditUpdate(
        ?ServerRequestInterface $request,
        ?string $modelClass,
        array $allowedAttributes = [],
    ): ?ResponseInterface {
        if ($request === null || $modelClass === null) {
            return null;
        }
        if (!is_subclass_of($modelClass, ActiveRecord::class)) {
            throw new InvalidConfigException(
                "GridEditTrait expects an ActiveRecord subclass, \"$modelClass\" given.",
            );
        }

        $method = strtoupper($request->getMethod());
        if ($method !== 'POST') {
            throw new HttpException(405, 'Grid edit update accepts POST only.');
        }

        $body = (array) ($request->getParsedBody() ?? []);
        $id = (int) ($body['id'] ?? 0);
        /** @var ActiveRecord|null $item */
        $item = $modelClass::findOne($id);
        if ($item === null) {
            throw new HttpException(404, 'Record not found.');
        }

        $formName = substr($modelClass, (int) strrpos($modelClass, '\\') + 1);
        $nested = is_array($body[$formName] ?? null) ? $body[$formName] : [];

        // whitelist: posted attributes outside editOnGrid columns are dropped
        $values = [];
        foreach ($allowedAttributes as $attribute) {
            if (!is_string($attribute) || $attribute === '') {
                continue;
            }
            if (array_key_exists($attribute, $body)) {
                $values[$attribute] = $body[$attribute];
            } elseif (array_key_exists($attribute, $nested)) {
                $values[$attribute] = $nested[$attribute];
            }
        }

        if ($values === []) {
            return self::gridEditJson(400, [
                'ok' => false,
                'error' => 'No whitelisted attribute was posted.',
            ]);
        }

        $item->load($values);
        if (!$item->validate()) {
            $errors = $item->getErrors();
            /** @var array<string, list<string>> $errors */
            return self::gridEditJson(422, ['ok' => false, 'errors' => $errors]);
        }

        $shortCircuit = $this->gridEditBeforeSave($item);
        if ($shortCircuit !== null) {
            return $shortCircuit;
        }

        try {
            $saved = $item->save();
        } catch (StaleObjectException $exception) {
            return self::gridEditJson(409, ['ok' => false, 'error' => $exception->getMessage()]);
        }

        if (!$saved) {
            return self::gridEditJson(500, ['ok' => false, 'error' => 'Save failed.']);
        }

        $attribute = (string) array_key_first($values);

        return self::gridEditJson(200, [
            'ok' => true,
            'id' => $id,
            'attribute' => $attribute,
            'value' => (string) $item->getAttributeValue($attribute),
        ]);
    }

    /**
     * columns() 設定から保存許可属性(editOnGrid)を抽出するヘルパ。生成コードの
     * ホワイトリストはこれで `columns()` から常に導かれるので、利用者は `columns()`
     * に `'editOnGrid' => true` を足すだけで編集が有効になる。
     *
     * @param list<array<string, mixed>> $columns
     * @return list<string>
     */
    protected function gridEditAttributesFromColumns(array $columns): array
    {
        $attributes = [];
        foreach ($columns as $column) {
            if (!is_array($column) || !(bool) ($column['editOnGrid'] ?? false)) {
                continue;
            }
            $attribute = $column['attribute'] ?? null;
            // ドットパス('category.name')はリレーション先の値なので保存不可(M71)
            if (is_string($attribute) && $attribute !== '' && !str_contains($attribute, '.')) {
                $attributes[] = $attribute;
            }
        }

        return $attributes;
    }

    /**
     * 保存直前の拡張ポイント(所有権チェック・ログ等)。非 null を返すと
     * 保存を取りやめてその応答を返す。
     */
    protected function gridEditBeforeSave(ActiveRecord $item): ?ResponseInterface
    {
        unset($item);

        return null;
    }

    /**
     * @param array<int|string, mixed> $payload
     */
    private function gridEditJson(int $status, array $payload): ResponseInterface
    {
        $response = new Response($status);
        $response->getBody()->write(
            (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );

        return $response->withHeader('Content-Type', 'application/json; charset=UTF-8');
    }
}
