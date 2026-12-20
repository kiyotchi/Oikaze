<?php

declare(strict_types=1);

namespace Oikaze\Ai;

use Nyholm\Psr7\Response;
use Oikaze\Base\HttpException;
use Oikaze\Web\Application;
use Oikaze\Web\Controller;
use Oikaze\Web\CallbackStream;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Ready-made chat endpoint (route id `ai`):
 *
 *   POST /ai/chat  {"input": "...", "messages": [...]?}
 *        → SSE stream of `data: {"delta":"..."}` lines, ending with `data: [DONE]`
 *
 * Protect it with `BearerTokenMiddleware` for API-token auth.
 */
final class AiController extends Controller
{
    public function __construct(string $id, Application $app)
    {
        parent::__construct($id, $app);
    }

    /**
     * @return list<ChatMessage>
     */
    public static function parseChatRequest(ServerRequestInterface $request): array
    {
        $body = (array) ($request->getParsedBody() ?? []);

        $messages = [];
        foreach ((array) ($body['messages'] ?? []) as $entry) {
            if (is_array($entry) && (string) ($entry['content'] ?? '') !== '') {
                $messages[] = ChatMessage::fromArray($entry);
            }
        }

        $input = trim((string) ($body['input'] ?? ''));
        if ($input === '' && $messages === []) {
            throw new HttpException(422, 'Provide "input" or "messages".');
        }

        return $messages === [] ? [ChatMessage::user($input)] : $messages;
    }

    /**
     * @param iterable<int, string> $chunks
     */
    public static function sseResponse(iterable $chunks): ResponseInterface
    {
        $generator = (static function () use ($chunks): \Generator {
            foreach ($chunks as $chunk) {
                yield 'data: ' . json_encode(
                    ['delta' => $chunk],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
                ) . "\n\n";
            }
            yield "data: [DONE]\n\n";
        })();

        return (new Response(200))
            ->withHeader('Content-Type', 'text/event-stream; charset=UTF-8')
            ->withHeader('Cache-Control', 'no-cache')
            ->withHeader('X-Accel-Buffering', 'no')
            ->withBody(new CallbackStream($generator));
    }

    public function actionChat(?ServerRequestInterface $request = null): ResponseInterface
    {
        /** @var AiComponent $ai */
        $ai = $this->app->container->get(AiComponent::class);
        $messages = self::parseChatRequest($request ?? throw new HttpException(400, 'Request required.'));

        return self::sseResponse($ai->streamChat($messages));
    }
}
