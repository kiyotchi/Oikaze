<?php

declare(strict_types=1);

/*
 * Global helper functions for static templates (M17).
 *
 * They are thin wrappers around ModelTemplateRuntime and only work while a
 * public/*.php static template is being executed by StaticTemplateHandler.
 */

if (!\function_exists('loadModelTemplate')) {
    /**
     * Marks the current file as a static template. Must be called before
     * createModelObject().
     */
    function loadModelTemplate(): void
    {
        \Oikaze\Web\StaticTemplate\ModelTemplateRuntime::current()->markLoaded();
    }
}

if (!\function_exists('createModelObject')) {
    /**
     * Builds the model object array from a $modelTemplate definition:
     * `['count' => int, 'offset' => int, 'limit' => int, 'model' => list<ModelRecord>]`.
     *
     * @param array<string, mixed> $modelTemplate
     * @return array{count: int, offset: int, limit: int, model: list<\Oikaze\Web\StaticTemplate\ModelRecord>}
     */
    function createModelObject(array $modelTemplate): array
    {
        return \Oikaze\Web\StaticTemplate\ModelTemplateRuntime::current()->createModelObject($modelTemplate);
    }
}
