<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace Example\models;

use Oikaze\Db\ActiveRecord;

class Category extends ActiveRecord // Gii 流: SearchModel に継承されるため final にしない
{
    public static function tableName(): string
    {
        return 'categories';
    }

    public function rules(): array
    {
        return [
        [['name'], 'required'],
        [ 'name', 'string', 'max' => 80 ],
        [ 'created_at', 'safe' ],
        ];
    }

    /** ラベル類の書き換えはここへ（soyokaze の model 再生成時、既存メソッドはスキップされる） */
    public function attributeLabels(): array
    {
        return ['name' => 'カテゴリ名', 'created_at' => '作成日時', 'id' => 'id'];
    }
    // ---- relations (FK-based) ----


    public function getMessages(): \Oikaze\Db\ActiveQuery
    {
        return $this->hasMany(\Example\models\Message::class, ['category_id' => 'id']);
    }

}
