<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * PSR-15 middleware pipeline.
 *
 * Accepts, in order of registration:
 *  - MiddlewareInterface instances (or class strings resolved from the container)
 *  - callables with the PSR-15 double-pass signature: fn($request, $next) => ResponseInterface
 */
final class MiddlewarePipeline implements RequestHandlerInterface
{
    /** @var list<MiddlewareInterface|callable> */
    private array $stack = [];

    public function __construct(
        private readonly ?\Oikaze\Di\Container $container = null,
        private readonly ?RequestHandlerInterface $terminalHandler = null,
    ) {
    }

    /**
     * @param MiddlewareInterface|callable|string|array<array-key, mixed> $middleware
     */
    public function pipe(MiddlewareInterface|callable|string|array $middleware): static
    {
        if (is_array($middleware)) {
            $class = $middleware['class'] ?? null;
            if (!is_string($class) || $class === '') {
                throw new \Oikaze\Di\InvalidConfigException("Middleware array definition requires a \"class\" key.");
            }
            if ($this->container === null) {
                throw new \Oikaze\Di\InvalidConfigException(
                    'Middleware array definitions require a container, use an instance instead.',
                );
            }
            $config = $middleware;
            unset($config['class']);
            $middleware = $this->container->create($class, $config);
        } elseif (is_string($middleware)) {
            if (!class_exists($middleware)) {
                throw new \Oikaze\Di\InvalidConfigException("Middleware class \"$middleware\" does not exist.");
            }
            $middleware = $this->container !== null
                ? $this->container->get($middleware)
                : new $middleware();
        }

        if (!$middleware instanceof MiddlewareInterface && !is_callable($middleware)) {
            throw new \Oikaze\Di\InvalidConfigException(
                'Middleware must implement ' . MiddlewareInterface::class . ' or be callable.',
            );
        }
        $this->stack[] = $middleware;

        return $this;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->runFrom(0, $request);
    }

    public function handleFromIndex(int $index, ServerRequestInterface $request): ResponseInterface
    {
        return $this->runFrom($index, $request);
    }

    private function runFrom(int $index, ServerRequestInterface $request): ResponseInterface
    {
        if ($index >= \count($this->stack)) {
            if ($this->terminalHandler === null) {
                throw new \RuntimeException('Middleware pipeline has no terminal request handler.');
            }

            return $this->terminalHandler->handle($request);
        }

        $next = new NextHandler($this, $index + 1);
        $middleware = $this->stack[$index];

        if ($middleware instanceof MiddlewareInterface) {
            return $middleware->process($request, $next);
        }

        return $middleware($request, $next);
    }
}

/**
 * @internal handler representing "run the rest of the pipeline"
 */
final class NextHandler implements RequestHandlerInterface
{
    public function __construct(
        private readonly MiddlewarePipeline $pipeline,
        private readonly int $index,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->pipeline->handleFromIndex($this->index, $request);
    }
}
