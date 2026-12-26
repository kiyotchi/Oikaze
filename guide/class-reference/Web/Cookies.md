# class Oikaze\Web\Cookies

Cookie response/request helpers on top of PSR-7 (M23)

```php
Cookies
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `Cookies::expire(string $name, string $path = '/', string $domain = '') : Oikaze\Web\Cookie` | Builds an expired cookie that removes the cookie on the client |
| `Cookies::get(Psr\Http\Message\ServerRequestInterface $request, string $name, mixed $default = null) : mixed` | — |
| `Cookies::set(Psr\Http\Message\ResponseInterface $response, Oikaze\Web\Cookie $cookie) : Psr\Http\Message\ResponseInterface` | Adds a Set-Cookie header to the response |
| `Cookies::setMany(Psr\Http\Message\ResponseInterface $response, Oikaze\Web\Cookie $cookies) : Psr\Http\Message\ResponseInterface` | — |
