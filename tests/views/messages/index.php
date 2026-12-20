<?php

declare(strict_types=1);

use Oikaze\Web\Html;

/**
 * @var list<Oikaze\Tests\Support\Models\Message> $messages
 */
?>
<h1 id="messages-title">Messages</h1>
<ul>
<?php foreach ($messages as $message): ?>
    <li class="message-item"><?= Html::encode($message->author) ?>: <?= Html::encode((string) $message->body) ?></li>
<?php endforeach; ?>
</ul>
