<?php

declare(strict_types=1);

/**
 * Test view files. Rendered by Oikaze\Tests\controllers\SiteController.
 *
 * @var string $name
 */
?>
<p id="greeting">Hello, <?= htmlspecialchars($name ?? 'Oikaze', ENT_QUOTES) ?>!</p>
