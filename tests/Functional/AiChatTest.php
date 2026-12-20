<?php

declare(strict_types=1);

namespace Oikaze\Tests\Functional;

use Oikaze\Ai\AiComponent;
use Oikaze\Ai\ChatWidget;
use Oikaze\Tests\Support\Models\FakeUser;
use Oikaze\Web\Application;
use Oikaze\Web\BearerTokenMiddleware;
use Oikaze\Web\RequestFactory;
use PHPUnit\Framework\TestCase;

/**
 * Chat endpoint (SSE) with bearer-token auth, exercised through the full stack.
 */
final class AiChatTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        FakeUser::$byId = ['token-ai-1' => new FakeUser('7', 'taro')];
        FakeUser::$byId['token-ai-1']->auth_key = 'auth-ai';

        $this->app = new Application(
            controllerNamespace: 'Oikaze\\Ai',
            config: [
                'middlewares' => [
                    ['class' => BearerTokenMiddleware::class, 'identityClass' => FakeUser::class],
                ],
                'components' => [
                    AiComponent::class => ['class' => AiComponent::class, 'driver' => 'echo'],
                ],
            ],
        );
    }

    /** @return string the concatenated deltas */
    private function deltas(string $sseBody): string
    {
        $out = '';
        foreach (explode("\n\n", $sseBody) as $event) {
            $line = trim($event);
            if (!str_starts_with($line, 'data: ') || $line === 'data: [DONE]') {
                continue;
            }
            $out .= (string) (json_decode(substr($line, 6), true)['delta'] ?? '');
        }

        return $out;
    }

    public function testChatStreamsSseWithBearerToken(): void
    {
        $response = $this->post('/ai/chat', ['input' => 'こんにちは']);

        $body = (string) $response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('text/event-stream; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        self::assertStringContainsString('data: {"delta":"', $body);
        self::assertSame('echo: こんにちは', $this->deltas($body));
        self::assertStringEndsWith("data: [DONE]\n\n", $body);
    }

    public function testChatWithoutTokenIs401(): void
    {
        $response = $this->app->handle(
            RequestFactory::create('POST', '/ai/chat', ['Accept' => 'application/json'], [], ['input' => 'hi']),
        );

        self::assertSame(401, $response->getStatusCode());
    }

    public function testChatWithMessageHistory(): void
    {
        $response = $this->post('/ai/chat', [
            'messages' => [
                ['role' => 'user', 'content' => '最初の質問'],
                ['role' => 'assistant', 'content' => '答え'],
                ['role' => 'user', 'content' => 'フォローアップ'],
            ],
        ]);

        self::assertSame('echo: フォローアップ', $this->deltas((string) $response->getBody()));
    }

    public function testChatWithEmptyBodyIs422(): void
    {
        $response = $this->post('/ai/chat');

        self::assertSame(422, $response->getStatusCode());
    }

    public function testChatWidgetMarkup(): void
    {
        $html = ChatWidget::render(['endpoint' => '/ai/chat']);

        self::assertStringContainsString('id="oikaze-chat"', $html);
        self::assertStringContainsString('data-endpoint="/ai/chat"', $html);
    }

    private function post(string $path, array $bodyParams = []): \Psr\Http\Message\ResponseInterface
    {
        return $this->app->handle(
            RequestFactory::create(
                'POST',
                $path,
                ['Authorization' => 'Bearer token-ai-1', 'Content-Type' => 'application/json'],
                [],
                $bodyParams,
            ),
        );
    }
}
