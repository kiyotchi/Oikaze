<?php

declare(strict_types=1);

/**
 * AI chat demo page (echo driver until an API key is configured).
 */
?>
<?= \Oikaze\Ai\ChatWidget::render(['endpoint' => '/ai/chat', 'title' => 'Oikaze AI チャット（echo ドライバ）']) ?>
