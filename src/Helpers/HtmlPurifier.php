<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

/**
 * HtmlPurifier (M68), Yii2 `yii\helpers\HtmlPurifier` style.
 *
 *   HtmlPurifier::process('<script>x</script><b>hi</b>');   // <b>hi</b>
 */
final class HtmlPurifier extends BaseHtmlPurifier
{
    /**
     * Purifies HTML: removes scripts, dangerous attributes and unknown tags.
     *
     * @param ?string $content the HTML to purify
     * @param array<string, mixed> $config HTMLPurifier config directives
     */
    public static function process(?string $content, array $config = []): string
    {
        return parent::process($content, $config);
    }

    /**
     * {@inheritdoc}
     *
     * @param array<string, mixed>|null $options
     */
    public static function setDefaults(?array $options): void
    {
        parent::setDefaults($options);
    }
}
