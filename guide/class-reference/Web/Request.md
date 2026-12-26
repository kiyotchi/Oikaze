# class Oikaze\Web\Request

Convenient accessor wrapper around a PSR-7 ServerRequestInterface (M23)

```php
Request
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Psr\Http\Message\ServerRequestInterface $request)` | — |
| `->body() : string` | Raw request body (seekable streams are rewound before/after reading) |
| `->cookie(string $name, mixed $default = null) : mixed` | — |
| `Request::current() : self` | 処理中のリクエストを取得する(Application::handle 内でのみ有効) |
| `Request::from(Psr\Http\Message\ServerRequestInterface $request) : self` | — |
| `Request::getCurrent() : ?Psr\Http\Message\ServerRequestInterface` | — |
| `->header(string $name, ?string $default = null) : ?string` | — |
| `->input(string $name, mixed $default = null) : mixed` | Body param first, then query param |
| `->isAjax() : bool` | — |
| `->isGet() : bool` | — |
| `->isPost() : bool` | — |
| `->method() : string` | — |
| `->path() : string` | — |
| `->post(string $name, mixed $default = null) : mixed` | — |
| `->psr() : Psr\Http\Message\ServerRequestInterface` | ラップされた生の PSR-7 リクエストを返す |
| `->query(string $name, mixed $default = null) : mixed` | — |
| `Request::setCurrent(?Psr\Http\Message\ServerRequestInterface $request) : ?Psr\Http\Message\ServerRequestInterface` | Sets the current request and returns the previous one (for restoring) |
| `->url() : string` | Full request URL (path + query string) |
