<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace Example\controllers\api;

use Example\models\Message;

/** Output whitelisting for Example\models\Message REST responses. */
final class MessageResource
{
    /** @var list<string> whitelisted attributes */
    public const FIELDS = array (
  0 => 'id',
  1 => 'author',
  2 => 'body',
  3 => 'created_at',
);

    /** @return array<string, mixed> */
    public static function toArray(\Example\models\Message $item): array
    {
        $data = [];
        foreach (self::FIELDS as $field) {
            $data[$field] = $item->getAttributeValue($field);
        }

        return $data;
    }
}
