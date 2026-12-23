<?php

declare(strict_types=1);

namespace Oikaze\Helpers;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Base class for HtmlPurifier (M68), Yii2 `BaseHtmlPurifier` style.
 *
 * Wraps {@link https://htmlpurifier.org ezyang/htmlpurifier} — the same
 * dependency Yii2 uses — to strip unsafe markup from user-supplied HTML.
 */
class BaseHtmlPurifier
{
    /**
     * Shared singleton config; `purify()` applies per-call options on top.
     *
     * @var array<string, mixed>|null
     */
    protected static ?array $defaultOptions = null;

    /**
     * Purifies HTML: removes scripts, dangerous attributes and unknown tags
     * while keeping safe markup.
     *
     *   HtmlPurifier::process('<script>x</script><b>hi</b>');   // <b>hi</b>
     *
     * @param ?string $content the HTML to purify
     * @param array<string, mixed> $config HTMLPurifier config directives
     * @return string the purified HTML
     */
    protected static function process(?string $content, array $config = []): string
    {
        $purifier = new HTMLPurifier(static::createConfig($config));

        return (string) $purifier->purify($content ?? '');
    }

    /**
     * Creates an HTMLPurifier config from the default and per-call options.
     *
     * @param array<string, mixed> $config HTMLPurifier config directives
     * @return object the HTMLPurifier_Config object
     */
    protected static function createConfig(array $config): object
    {
        $purifierConfig = HTMLPurifier_Config::createDefault();
        foreach (static::$defaultOptions ?? [] as $key => $value) {
            $purifierConfig->set((string) $key, $value);
        }
        foreach ($config as $key => $value) {
            $purifierConfig->set((string) $key, $value);
        }

        // Safe default allowlist only when the caller did not control it
        // (checked before any get() call to avoid lazy finalization).
        if (isset(static::$defaultOptions['HTML.Allowed'])
            || isset(static::$defaultOptions['HTML.AllowedElements'])
            || isset($config['HTML.Allowed'])
            || isset($config['HTML.AllowedElements'])) {
            return $purifierConfig;
        }
        $purifierConfig->set('HTML.AllowedElements', 'a,abbr,b,blockquote,br,code,col,colgroup,dd,del,div,dl,dt,em,h1,h2,h3,h4,h5,h6,i,img,li,ol,p,pre,q,small,span,strike,strong,sub,sup,table,tbody,td,tfoot,th,thead,tr,u,ul');
        $purifierConfig->set('HTML.AllowedAttributes', '*.class,*.title,a.href,a.rel,img.src,img.alt,img.width,img.height,pre.style,div.style');

        return $purifierConfig;
    }

    /**
     * Sets framework-wide defaults for every `process()` call; pass `null`
     * to reset.
     *
     * @param array<string, mixed>|null $options
     */
    public static function setDefaults(?array $options): void
    {
        static::$defaultOptions = $options;
    }
}
