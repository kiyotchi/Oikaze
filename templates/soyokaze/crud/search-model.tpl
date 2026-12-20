<?php

// @generated Oikaze — safe to regenerate

// SearchModel for %MODEL_FQ% — 検索条件の追加・変更はここを編集する（拡張ポイント）。

declare(strict_types=1);

namespace %NS%;

use Oikaze\Data\ModelSearchFilter;
use Oikaze\Db\ActiveQuery;
use %MODEL_USE%;

final class %SEARCH_CLASS% extends \%MODEL_USE%

{

%RANGE_PROPS%

    public function rules(): array

    {

        return [

            [[%ATTR_LIST%], 'safe'],

        ];

    }

    /**

     * @param array<string, mixed> $params raw query params (flat or ['%SEARCH_CLASS%' => [...]])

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

