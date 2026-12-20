<?php

declare(strict_types=1);

namespace Oikaze\Web;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Convenient accessor wrapper around a PSR-7 ServerRequestInterface (M23).
 *
 *   $req = Request::from($psrRequest);       // or Request::current() inside a request
 *   $req->query('page', 1);
 *   $req->post('name');
 *   $req->input('name');                     // body first, then query
 *   $req->isPost(); $req->isAjax();
 *   $req->header('Accept'); $req->cookie('sid');
 *   $req->path(); $req->url(); $req->body();
 *
 * Application::handle() tracks the current request for Request::current()
 * (restored afterwards), so static-like usage works inside controllers/views.
 */
final class Request
{
    private static ?ServerRequestInterface $current = null;

    public function __construct(private readonly ServerRequestInterface $request)
    {
    }

    public static function from(ServerRequestInterface $request): self
    {
        return new self($request);
    }

    /**
     * Sets the current request and returns the previous one (for restoring).
     */
    public static function setCurrent(?ServerRequestInterface $request): ?ServerRequestInterface
    {
        $previous = self::$current;
        self::$current = $request;

        return $previous;
    }

    public static function getCurrent(): ?ServerRequestInterface
    {
        return self::$current;
    }

    /**
     * Wraps the request currently being handled by Application.
     */
    public static function current(): self
    {
        if (self::$current === null) {
            throw new \RuntimeException('No current request is active (Request::current() is only available while handling a request).');
        }

        return new self(self::$current);
    }

    public function psr(): ServerRequestInterface
    {
        return $this->request;
    }

    public function query(string $name, mixed $default = null): mixed
    {
        $params = $this->request->getQueryParams();

        return array_key_exists($name, $params) ? $params[$name] : $default;
    }

    public function post(string $name, mixed $default = null): mixed
    {
        $body = $this->request->getParsedBody();
        if (!is_array($body)) {
            return $default;
        }

        return array_key_exists($name, $body) ? $body[$name] : $default;
    }

    /**
     * Body param first, then query param.
     */
    public function input(string $name, mixed $default = null): mixed
    {
        $body = $this->request->getParsedBody();
        if (is_array($body) && array_key_exists($name, $body)) {
            return $body[$name];
        }
        $query = $this->request->getQueryParams();

        return array_key_exists($name, $query) ? $query[$name] : $default;
    }

    public function method(): string
    {
        return strtoupper($this->request->getMethod());
    }

    public function isGet(): bool
    {
        return $this->method() === 'GET';
    }

    public function isPost(): bool
    {
        return $this->method() === 'POST';
    }

    public function isAjax(): bool
    {
        return AjaxValidation::requested($this->request);
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $value = $this->request->getHeaderLine($name);

        return $value !== '' ? $value : $default;
    }

    public function cookie(string $name, mixed $default = null): mixed
    {
        $cookies = $this->request->getCookieParams();

        return array_key_exists($name, $cookies) ? $cookies[$name] : $default;
    }

    /**
     * Full request URL (path + query string).
     */
    public function url(): string
    {
        return (string) $this->request->getUri();
    }

    public function path(): string
    {
        return $this->request->getUri()->getPath();
    }

    /**
     * Raw request body (seekable streams are rewound before/after reading).
     */
    public function body(): string
    {
        $stream = $this->request->getBody();
        if ($stream->isSeekable()) {
            $stream->rewind();
        }
        $contents = $stream->getContents();
        if ($stream->isSeekable()) {
            $stream->rewind();
        }

        return $contents;
    }
}
