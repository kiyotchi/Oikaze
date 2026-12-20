<?php

declare(strict_types=1);

use Oikaze\Web\Html;

/**
 * @var Oikaze\Tests\Support\Models\Message $message
 */
$firstError = static fn (string $attribute): ?string => $message->getErrors()[$attribute][0] ?? null;
?>
<h1>メッセージを投稿</h1>
<form method="post" action="/messages/create">
    <?= Html::label($message->getAttributeLabel('author'), 'author') ?>
    <?= Html::input('text', 'author', (string) $message->author, ['id' => 'author']) ?>
    <?php if (($error = $firstError('author')) !== null): ?>
        <?= Html::tag('p', Html::encode($error), ['class' => 'author-error text-red-600']) ?>
    <?php endif; ?>
    <?= Html::textarea('body', (string) $message->body, ['id' => 'body']) ?>
    <?php if (($error = $firstError('body')) !== null): ?>
        <?= Html::tag('p', Html::encode($error), ['class' => 'body-error text-red-600']) ?>
    <?php endif; ?>
    <?= Html::button('投稿する') ?>
</form>
