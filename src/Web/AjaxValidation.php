<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Oikaze\Validators\ValidatesModel;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Yii2 `enableAjaxValidation` equivalent (M16).
 *
 * Contract:
 * - detection: `X-Requested-With: XMLHttpRequest` header or `_ajax=1`
 *   (query or parsed body)
 * - response JSON (HTTP 200): attribute => list of messages; when valid the
 *   sentinel `{"": ""}` is returned
 * - only the requested $attributes are validated (null = all attributes)
 */
final class AjaxValidation
{
    public static function requested(ServerRequestInterface $request): bool
    {
        $requestedWith = trim($request->getHeaderLine('X-Requested-With'));
        if (strcasecmp($requestedWith, 'XMLHttpRequest') === 0) {
            return true;
        }

        $query = $request->getQueryParams();
        if (array_key_exists('_ajax', $query)) {
            return self::isTruthy($query['_ajax']);
        }

        $body = $request->getParsedBody();
        if (is_array($body) && array_key_exists('_ajax', $body)) {
            return self::isTruthy($body['_ajax']);
        }

        return false;
    }

    /**
     * Yii2 ActiveForm::validate equivalent JSON string.
     *
     * @param list<string>|null $attributes
     */
    public static function errorsJson(ValidatesModel $model, ?array $attributes = null): string
    {
        $errors = $model->getErrors();

        if ($attributes !== null) {
            $errors = array_intersect_key($errors, array_flip($attributes));
        }

        if ($errors === []) {
            return (string) json_encode(['' => '']);
        }

        return (string) json_encode($errors, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Loads the model from the request (GET params merged with the parsed body)
     * and validates the given attributes.
     *
     * @param list<string>|null $attributes
     * @return string JSON string (same format as errorsJson())
     */
    public static function validateRequest(ServerRequestInterface $request, ValidatesModel $model, ?array $attributes = null): string
    {
        $body = $request->getParsedBody();
        $data = array_merge($request->getQueryParams(), is_array($body) ? $body : []);

        $model->load($data);
        $model->validate($attributes);

        return self::errorsJson($model, $attributes);
    }

    private static function isTruthy(mixed $value): bool
    {
        return is_scalar($value) && (string) $value === '1';
    }
}
