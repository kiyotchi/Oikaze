# テスティング(M41)

```php
final class MyTest extends \Oikaze\Testing\TestCase
{
    protected function setUp(): void
    {
        $this->useDb(new \Oikaze\Db\Connection(['dsn' => 'sqlite::memory:']));
        $this->runApp(['middlewares' => [\Oikaze\Web\SessionMiddleware::class]]);
    }

    public function testFlow(): void
    {
        $this->actingAs($identity);
        $response = $this->post('/messages/create', ['title' => 'x']);
        $this->assertStatus($response, 201);
        $this->assertSee($response, '作成しました');
        $this->assertJsonPath($response, 'items.0.title', 'x');
        $this->assertDatabaseHas('messages', ['title' => 'x']);
    }
}
```

Fake:
- `fakeMail()` → `assertSentTo / assertSubjectContains`
- `fakeQueue()` → `assertPushed(Class, filter, times)`
- `swap(Service::class, $instance)` — コンテナ差し替え(tearDown で復元)

`assertSee / assertSeeInOrder / assertJsonPath / assertDatabaseHas / assertDatabaseMissing / assertDatabaseCount`
