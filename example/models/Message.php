<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace Example\models;

use Oikaze\Db\ActiveRecord;

class Message extends ActiveRecord // SearchModel 継承のため final にしない
{
    public static function tableName(): string
    {
        return 'messages';
    }

    public function rules(): array
    {
        return [
            [['author', 'body'], 'required'],
            ['author', 'string', 'max' => 120],
            ['body', 'string', 'max' => 2000],
            ['status', 'in', 'range' => ['draft', 'published']],
            ['is_public', 'boolean'],
            ['category_id', 'integer'],
            ['created_at', 'safe'],
        ];
    }

    /** ラベル類の書き換えはここへ（soyokaze の model 再生成時、既存メソッドはスキップされる） */
    public function attributeLabels(): array
    {
        return ['author' => '投稿者', 'body' => '本文', 'status' => '状態', 'is_public' => '公開', 'category_id' => 'カテゴリ', 'created_at' => '作成日時'];
    }

    // ---- relations (FK-based) ----

    public function getCategory(): \Oikaze\Db\ActiveQuery
    {
        return $this->hasOne(\Example\models\Category::class, ['id' => 'category_id']);
    }
}
