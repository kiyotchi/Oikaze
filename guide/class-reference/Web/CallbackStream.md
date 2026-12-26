# class Oikaze\Web\CallbackStream

A read-only PSR-7 stream fed by a generator (for SSE / streaming responses). Each string the generator yields becomes available via read()

```php
CallbackStream implements StreamInterface, Stringable
```

```php
namespace Oikaze\Web;
```

## メソッド

| メソッド | 概要 |
|---|---|

| `->__construct(Generator $generator)` | — |
| `->__toString() : string` | — |
| `->close() : void` | — |
| `->detach()` | — |
| `->eof() : bool` | — |
| `->getContents() : string` | — |
| `->getMetadata(?string $key = null)` | — |
| `->getSize() : ?int` | — |
| `->isReadable() : bool` | — |
| `->isSeekable() : bool` | — |
| `->isWritable() : bool` | — |
| `->read(int $length) : string` | — |
| `->rewind() : void` | — |
| `->seek(int $offset, int $whence = 0) : void` | — |
| `->tell() : int` | — |
| `->write(string $string) : int` | — |
