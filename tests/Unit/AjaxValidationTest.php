<?php

declare(strict_types=1);

namespace Oikaze\Tests\Unit;

use Oikaze\Base\FormModel;
use Oikaze\Base\I18N;
use Oikaze\View\FormAjax;
use Oikaze\Web\AjaxValidation;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Oikaze\Web\Html;
use Oikaze\Web\RequestFactory;
use PHPUnit\Framework\TestCase;

/**
 * M16: Ajax validation runtime contracts.
 */
final class AjaxValidationTest extends TestCase
{
    protected function tearDown(): void
    {
        I18N::reset();
    }

    private function form(): FormModel
    {
        return new class extends FormModel {
            public string $name = '';
            public string $email = '';

            public function rules(): array
            {
                return [
                    [['name', 'email'], 'required'],
                    ['email', 'email'],
                ];
            }

            public function attributeLabels(): array
            {
                return ['name' => 'Name', 'email' => 'Email'];
            }
        };
    }

    public function testRequestedDetectsHeaderQueryAndBody(): void
    {
        $header = RequestFactory::create('POST', '/x', ['X-Requested-With' => 'XMLHttpRequest']);
        self::assertTrue(AjaxValidation::requested($header));

        $lower = RequestFactory::create('POST', '/x', ['X-Requested-With' => 'xmlhttprequest']);
        self::assertTrue(AjaxValidation::requested($lower));

        $query = RequestFactory::create('POST', '/x?_ajax=1');
        self::assertTrue(AjaxValidation::requested($query));

        $body = RequestFactory::create('POST', '/x', [], [], ['_ajax' => '1']);
        self::assertTrue(AjaxValidation::requested($body));

        $plain = RequestFactory::create('POST', '/x', [], [], ['_ajax' => '0']);
        self::assertFalse(AjaxValidation::requested($plain));

        self::assertFalse(AjaxValidation::requested(RequestFactory::create('POST', '/x')));
    }

    public function testErrorsJsonReturnsMessagesOrSentinel(): void
    {
        I18N::setLocale('en');
        $form = $this->form();

        $form->load(['name' => '', 'email' => 'bad']);
        $form->validate();
        $json = AjaxValidation::errorsJson($form);
        $decoded = json_decode($json, true);

        self::assertSame(['name' => ['Name is required.'], 'email' => ['Email is not a valid email address.']], $decoded);

        $valid = $this->form();
        $valid->load(['name' => 'Ai', 'email' => 'ai@example.com']);
        $valid->validate();
        self::assertSame('{"":""}', AjaxValidation::errorsJson($valid));
    }

    public function testErrorsJsonFiltersRequestedAttributes(): void
    {
        I18N::setLocale('en');
        $form = $this->form();
        $form->load(['name' => '', 'email' => 'bad']);
        $form->validate();

        $decoded = json_decode(AjaxValidation::errorsJson($form, ['name']), true);
        self::assertSame(['name' => ['Name is required.']], $decoded);
    }

    public function testOnlyAttributesValidationLimitsErrors(): void
    {
        I18N::setLocale('en');
        $form = $this->form();
        $form->load(['name' => '', 'email' => 'bad']);

        self::assertFalse($form->validate(['name']));
        self::assertSame(['name'], array_keys($form->getErrors()));
    }

    public function testControllerValidateAjaxEarlyBranch(): void
    {
        I18N::setLocale('en');
        $app = new Application(
            controllerNamespace: 'Oikaze\\Tests\\controllers',
            config: ['viewPath' => __DIR__ . '/../views'],
        );
        $controller = new class ('test', $app) extends Controller {
        };

        // Ajax request with invalid data -> 200 JSON errors
        $request = RequestFactory::create(
            'POST',
            '/messages/create',
            ['X-Requested-With' => 'XMLHttpRequest'],
            [],
            ['name' => '', 'email' => 'bad'],
        );
        $form = $this->form();
        $response = $controller->validateAjax($request, $form);

        self::assertNotNull($response);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        $decoded = json_decode((string) $response->getBody(), true);
        self::assertArrayHasKey('name', $decoded);
        self::assertArrayHasKey('email', $decoded);

        // valid -> sentinel
        $okRequest = RequestFactory::create(
            'POST',
            '/messages/create',
            ['X-Requested-With' => 'XMLHttpRequest'],
            [],
            ['name' => 'Ai', 'email' => 'ai@example.com'],
        );
        $okResponse = $controller->validateAjax($okRequest, $this->form());
        self::assertNotNull($okResponse);
        self::assertSame('{"":""}', (string) $okResponse->getBody());

        // normal request -> null (caller continues normal flow)
        $normal = RequestFactory::create('POST', '/messages/create', [], [], ['name' => '']);
        self::assertNull($controller->validateAjax($normal, $this->form()));

        // _ajax=1 body works as fallback detection
        $fallback = RequestFactory::create(
            'POST',
            '/messages/create',
            [],
            [],
            ['name' => '', 'email' => 'bad', '_ajax' => '1'],
        );
        $fallbackResponse = $controller->validateAjax($fallback, $this->form(), ['email']);
        self::assertNotNull($fallbackResponse);
        $decodedFallback = json_decode((string) $fallbackResponse->getBody(), true);
        self::assertSame(['email'], array_keys($decodedFallback));
    }

    public function testHtmlFirstErrorAlwaysRendersDataErrorNode(): void
    {
        I18N::setLocale('en');
        $form = $this->form();
        $form->load(['name' => '', 'email' => 'bad']);
        $form->validate();

        $node = Html::firstError($form, 'name');
        self::assertStringContainsString('data-error="name"', $node);
        self::assertStringContainsString('Name is required.', $node);

        $valid = $this->form();
        $valid->load(['name' => 'Ai', 'email' => 'ai@example.com']);
        $valid->validate();
        $emptyNode = Html::firstError($valid, 'name');
        self::assertStringContainsString('data-error="name"', $emptyNode);
        self::assertStringContainsString('></p>', $emptyNode);
    }

    public function testFormAjaxScriptIsVanillaJsTargetingDataAttributes(): void
    {
        $script = FormAjax::script();

        self::assertStringContainsString('<script>', $script);
        self::assertStringContainsString('</script>', $script);
        self::assertStringContainsString('data-oikaze-form', $script);
        self::assertStringContainsString('XMLHttpRequest', $script);
        self::assertStringContainsString('data-error', $script);
        self::assertStringContainsString('FormData', $script);
        self::assertStringNotContainsString('jquery', strtolower($script));
        // idempotent initialization guard
        self::assertStringContainsString('__oikazeFormAjaxLoaded', $script);
    }
}
