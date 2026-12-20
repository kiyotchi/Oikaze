<?php
// @generated Oikaze — safe to regenerate
// SearchModel for \Example\models\Message — 検索条件の追加・変更はここを編集する（拡張ポイント）。
declare(strict_types=1);

namespace Example\models;

use Oikaze\Data\ModelSearchFilter;
use Oikaze\Db\ActiveQuery;
use Example\models\Message;

final class MessageSearch extends \Example\models\Message
{

    public function rules(): array
    {
        return [
            [['id', 'author', 'body', 'created_at'], 'safe'],
        ];
    }

    /**
     * @param array<string, mixed> $params raw query params (flat or ['MessageSearch' => [...]])
     */
    public function search(array $params = []): ActiveQuery
    {
        $short = substr(static::class, (int) strrpos(static::class, '\\') + 1);
        $data = (isset($params[$short]) && is_array($params[$short])) ? $params[$short] : $params;
        $this->load($data);

        $query = static::find();

        return (new ModelSearchFilter())->apply($query, $this);
    }
}