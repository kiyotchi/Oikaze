<?php

declare(strict_types=1);

namespace Oikaze\Assets;

/**
 * GridView セル編集モーダルのランタイム JS(M62)。
 * `AssetManager::ensure([GridEditAsset::class])` で publish し、得られた URL を
 * `GridView::widget(options: ['editJs' => [...]])` へ渡す。
 */
final class GridEditAsset extends AssetBundle
{
    public string $basePath = __DIR__ . '/../../assets/grid';

    /** @var list<string> */
    public array $js = ['grid-edit.js'];
}
