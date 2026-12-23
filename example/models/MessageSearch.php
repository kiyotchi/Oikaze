<?php
// @generated Oikaze — safe to regenerate
// SearchModel for \Example\models\Message — 検索条件の追加・変更はここを編集する（拡張ポイント）。
declare(strict_types=1);

namespace Example\models;


final class MessageSearch extends \Example\models\Message
{

    public function rules(): array
    {
        return [
            [['id', 'author', 'body', 'status', 'is_public', 'category_id', 'created_at'], 'safe'],
        ];
    }

    /**
     * 空文字は「条件なし」として読み込まない。ActiveRecord::setAttribute は列の
     * phpType に合わせてキャストするため、数値列へ '' を読まされると 0 になり、
     * 「--(全件)」を選択したのに 0 条件(=真偽選択肢の いいえ 等)が適用されてしまう。
     * ModelSearchFilter は ''/null をスキップするので、読み込み段階で空を捨てる。
     */
    public function setAttribute(string $attribute, mixed $value): void
    {
        if (\is_string($value) && trim($value) === '') {
            return;
        }

        parent::setAttribute($attribute, $value);
    }

    /**
     * @param array<string, mixed> $params raw query params (flat or ['MessageSearch' => [...]])
     */
    public function search(array $params = []): \Oikaze\Db\ActiveQuery
    {
        $short = substr(static::class, (int) strrpos(static::class, '\\') + 1);
        $data = (isset($params[$short]) && is_array($params[$short])) ? $params[$short] : $params;
        $this->load($data);

        $query = static::find();

        return (new \Oikaze\Data\ModelSearchFilter())->apply($query, $this);
    }
}