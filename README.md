# flyokai/data-service

> User docs → [`README.md`](README.md) · Agent quick-ref → [`CLAUDE.md`](CLAUDE.md) · Agent deep dive → [`AGENTS.md`](AGENTS.md)

> Socket-based async service layer for Flyokai — channel dispatching, OAuth handshake, request routing, middleware, and timeouts.

Stand up a long-running service that accepts connections, authenticates them with OAuth, and routes typed request/response messages over an AMPHP `StreamChannel` using [`flyokai/amp-channel-dispatcher`](https://github.com/flyokai/amp-channel-dispatcher).

## Features

- **`SocketDataServer`** — listens on socket addresses, manages multiple `ServerSocket`s and per-client handlers
- **OAuth handshake** — first message must be `AccessToken`; the server validates it before serving anything else
- **`Router`** — maps request class name → `RequestHandler`; topologically sorted middleware stack
- **`HandlerGuard`** — authorization gate via `RequestDefender`
- **Fluent builders** — `ServerBuilder` → `RouterBuilder` → `ServerRunner`, frozen after start
- **`TimeoutQueue`** — priority queue with 1-second EventLoop tick granularity
- **Built-in handlers** — `PingHandler`, `EchoIteratorHandler`

## Installation

```bash
composer require flyokai/data-service
```

## Architecture

```
Client → Socket → OAuth Handshake → StreamChannel → Dispatcher → Router → Middleware → Handler → Response
```

1. Client connects → `SocketDataServer::accept()`
2. `ClientHandlerImpl` is created
3. **OAuth handshake** — first message must be `AccessToken`
4. `StreamChannel` + `Dispatcher` initialised
5. Dispatcher loop: receive → route → middleware → handler → send response
6. Loop until client closes or timeout fires

## Quick start

```php
use Flyokai\DataService\Builder\ServerBuilder;
use Flyokai\DataService\Builder\RouterBuilder;
use Flyokai\DataService\Builder\ServerRunner;
use Flyokai\DataService\RequestHandler\PingHandler;
use Flyokai\DataServiceMessage\Request\Ping;

$router = (new RouterBuilder($logger))
    ->addRoute(Ping::class, new PingHandler())
    ->build();

$server = (new ServerBuilder($logger))
    ->withAddress('127.0.0.1:9100')
    ->build();

$runner = new ServerRunner($server, $router, $logger);
$runner->start();
```

In Flyokai, you don't construct these by hand — the `WorkerBootstrap` wires them via DI named singletons (`dataServerRunner:default`, `dataServerBuilder:default`, `dataRouterBuilder:default`).

## Components

| Class | Role |
|-------|------|
| `SocketDataServer` | Socket listener; accepts connections, spawns `ClientHandler`s |
| `ClientHandlerImpl` | Per-client `StreamChannel` dispatcher; OAuth validation; timeout management |
| `ClientContext` | Per-client state — client ref, dispatcher ref, `oauth_client_id` (`WeakReference`s) |
| `Router` | Maps request class → `RequestHandler`, applies middleware |
| `HandlerGuard` | Calls `RequestDefender::defend()` before delegating |
| `RequestDefender` (interface) | Pluggable authorization predicate; `CompositionDefender` (chain) and `EmptyDefender` (no-op) ship by default |
| `RouterBuilder` | Wraps routes with `HandlerGuard`, registers middleware |
| `ServerBuilder` | Creates `SocketDataServer` from state (logger, factories) |
| `ServerRunner` | Orchestrates: build server → build router → start. Statuses: None → Starting → Started → Stopping → Stopped |
| `TimeoutQueue` | EventLoop-tick priority queue for stream/client timeouts |
| `RemoteDdlTableJar` / `RemoteDdlTableJarImpl` | Fetches `DdlTableJar` from a server via `ClientContext` |

## DI configuration

The package's `diconfig.php` aliases the interfaces to default implementations:

- `ClientHandler` → `ClientHandlerImpl`
- `DataServer` → `SocketDataServer`
- `ServerBuilder` → `ServerBuilderImpl`
- `RemoteDdlTableJar` → `RemoteDdlTableJarImpl`

`diconfig_worker.php` exposes named singletons (one per service):

- `dataServerRunner:default`
- `dataServerBuilder:default`
- `dataRouterBuilder:default`

## Bootstrap variants

Provided: `BaseBootstrap`, `WebBootstrap`, `WorkerBootstrap`, `CliBootstrap`, `ClusterBootstrap`, `SetupBootstrap`. `WorkerBootstrap` registers the built-in routes (`Ping`, `EchoIterator`, `IteratorContinue`) and configures the builders.

## Middleware

```php
final class LoggingMiddleware implements Middleware
{
    public function handleRequest(Request $request, RequestHandler $next): Response
    {
        $this->logger->info('serving', ['type' => $request::class]);
        return $next->handleRequest($request);
    }
}

$routerBuilder->addMiddleware(new LoggingMiddleware(), before: ['auth']);
```

Middleware is topologically sorted (via `before` / `after` / `depends`) and applied at `Router::onStart()`.

## Gotchas

- **Routes must be registered before start** — `Router::addRoute()` after `onStart()` throws `Error`.
- **OAuth token required first** — `ClientHandlerImpl` strictly expects `AccessToken` as the first message.
- **`WeakReference`s clean up silently** — accessing a GC'd dispatcher/handler throws `ClientHandlerException`.
- **Middleware applied at start** — the stack is static after `Router::onStart()`. You can't add middleware mid-flight.
- **`TimeoutQueue` ~1s accuracy** — `EventLoop::repeat(1)` granularity.
- **Builders frozen after start** — `tuneConfig()` throws if the runner has already started.
- **Handlers are synchronous (in spirit)** — they return a `Response`. For concurrent work inside a handler, use `Amp\Future`, `async()`, etc.

## See also

- [`flyokai/amp-channel-dispatcher`](https://github.com/flyokai/amp-channel-dispatcher) — the underlying request/response dispatcher
- [`flyokai/data-service-message`](https://github.com/flyokai/data-service-message) — the concrete request/response DTOs
- [`flyokai/oauth-server`](https://github.com/flyokai/oauth-server) — issues and validates the access tokens used in the handshake

## License

MIT
