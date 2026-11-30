---
title: How do you test Laravel facades without mocking them?
description: Most facade mocks only check that a method name was called. Laravel ships a stronger alternative for the common facades, and Double's refusal to mock them is a good prompt to use it.
published: 2026-11-28
---

# How do you test Laravel facades without mocking them?

```php
Cache::shouldReceive('remember')->andReturn(0.92);
```

```
Can't configure `remember` on a double for `Illuminate\Cache\CacheManager` because it doesn't declare this method.

`remember` may be handled by `__call()`, but only declared methods can be doubled. Instead, double the class that declares `remember`.
```

With `Facade::useDouble()`, a facade's `shouldReceive()` and `expects()` configure a Double instead of a Mockery mock. Most facade roots are managers. `CacheManager` doesn't declare `remember()`. It forwards the call through `__call()` to a cache store. Only declared methods can be doubled, [for reasons covered separately](why-doesnt-double-mock-magic-methods.md), so the test above fails.

You could double `Illuminate\Cache\Repository` and bind it yourself. But a facade mock was rarely a strong test to begin with. It checks that your code called a method name with some arguments. It doesn't check that the code works. For the common facades, Laravel ships something better.

## Cache

```php
public function rate(string $currency): float
{
    return Cache::remember("rates.{$currency}", 3600, fn () => $this->client->fetch($currency));
}
```

### Before

```php
Cache::shouldReceive('remember')
    ->with('rates.EUR', 3600, Mockery::type(Closure::class))
    ->andReturn(0.92);

$this->assertSame(0.92, $rates->rate('EUR'));
```

The closure never runs, so the cache miss is never tested. The test also locks in `remember()`. Rewrite the method with `get()` and `put()` and the test fails, even though the behavior is the same.

### After

Laravel's default `phpunit.xml` uses the array cache store. Put a real value in it, or let the code put one there.

```php
public function test_returns_cached_rate(): void
{
    Cache::put('rates.EUR', 0.92);

    $rates = new ExchangeRates(Double::for(RatesClient::class));

    $this->assertSame(0.92, $rates->rate('EUR'));
}

public function test_fetches_and_caches_missing_rate(): void
{
    $client = Double::for(RatesClient::class);
    $client->expects('fetch')->with('EUR')->returns(0.92);

    $rates = new ExchangeRates($client);

    $this->assertSame(0.92, $rates->rate('EUR'));
    $this->assertSame(0.92, Cache::get('rates.EUR'));
}
```

Both paths run now. Double still has a job: `RatesClient` is your own class, and its `fetch()` is declared.

## HTTP

```php
public function user(string $username): array
{
    return Http::get("https://api.github.com/users/{$username}")->throw()->json();
}
```

### Before

```php
$response = Mockery::mock(Response::class);
$response->shouldReceive('throw')->andReturnSelf();
$response->shouldReceive('json')->andReturn(['login' => 'jmac']);

Http::shouldReceive('get')
    ->with('https://api.github.com/users/jmac')
    ->andReturn($response);

$this->assertSame('jmac', $github->user('jmac')['login']);
```

Two mocks, and the second one copies how `Response` behaves. Nothing checks that `throw()` actually throws on an error status.

### After

```php
Http::fake([
    'api.github.com/users/jmac' => Http::response(['login' => 'jmac']),
]);

$this->assertSame('jmac', $github->user('jmac')['login']);

Http::assertSent(fn (Request $request) => $request->url() === 'https://api.github.com/users/jmac');
```

The request goes through the real `PendingRequest`. Only the transport is faked. Testing the failure is one more line: `Http::response(status: 404)`, then expect a `RequestException`.

## Mail

```php
Mail::to($order->user)->send(new OrderShipped($order));
```

### Before

```php
$pending = Mockery::mock(PendingMail::class);
$pending->shouldReceive('send')->with(Mockery::type(OrderShipped::class));

Mail::shouldReceive('to')->with($user)->andReturn($pending);
```

This checks the mailable's class but not which order it's for. It also depends on `to()` being chained before `send()`.

### After

```php
Mail::fake();

$this->post("/orders/{$order->id}/ship");

Mail::assertSent(OrderShipped::class, fn (OrderShipped $mail) => $mail->hasTo($user) && $mail->order->is($order));
```

This asserts what was sent and who it went to, not how the code got there. Sending through `Mail::send()` instead of `Mail::to()` would still pass.

## Storage

```php
Storage::put("reports/{$month}.csv", $this->toCsv($orders));
```

### Before

```php
Storage::shouldReceive('put')
    ->with('reports/2026-11.csv', Mockery::any())
    ->andReturn(true);
```

`Mockery::any()` skips the part that matters: the file's contents.

### After

```php
Storage::fake();

$exporter->export('2026-11');

Storage::assertExists('reports/2026-11.csv', "id,total\n1,100\n");
```

`Storage::fake()` swaps the default disk for a real local disk in a temporary directory. The file is actually written, and `assertExists()` checks its contents.

## The pattern

Each "after" test swaps in a working implementation behind the facade and checks the result: a value in the cache, a request that was sent, a mailable that went out, a file on disk. The code under test runs as it would in production. The tests stop failing when you refactor the code, and start failing when it breaks.

Other facades follow the same pattern:

- `Queue` and `Bus`: `Queue::fake()` or `Bus::fake()`, then `Queue::assertPushed()`.
- `Process`: `Process::fake()`, then `Process::assertRan()`.
- `DB`: a real database, such as in-memory SQLite with `RefreshDatabase`, then `assertDatabaseHas()`.
- `Auth`: `actingAs()` with a real user, then `assertAuthenticated()` or `assertGuest()`.
- `Session`: `withSession()`, then `assertSessionHas()` on the response.
- `Date`: `travelTo()` or `freezeTime()`.

When none of these fit, call `Facade::useMockery()` in that test to mock the facade with Mockery as before.
