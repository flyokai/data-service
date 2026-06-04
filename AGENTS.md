# flyokai/data-service

> User docs → [`README.md`](README.md) · Agent quick-ref → [`CLAUDE.md`](CLAUDE.md) · Agent deep dive → [`AGENTS.md`](AGENTS.md)

Socket-based async request-response service layer with channel dispatching, OAuth authentication, and middleware support.

## Key Abstractions

### DataServer
- `DataServer` interface: `start(RequestHandler, ErrorHandler)`, `stop()`, onStart/onStop callbacks
- `SocketDataServer` — socket listener, manages multiple ServerSockets and ClientHandlers
- `DataServerStatus` enum: Starting, Started, Stopping, Stopped

### Client Handling
- `ClientHandler` interface / `ClientHandlerImpl` — StreamChannel dispatcher, OAuth validation, timeout management
- `ClientContext` — per-client state: client ref, dispatcher ref, oauth_client_id (uses WeakReference)
- `TimeoutQueue` — priority queue with 1-second EventLoop ticks for stream/client timeouts

### Request Routing
- `Router` — maps request class name → RequestHandler, applies middleware stack
- `HandlerGuard` / `HandlerGuardImpl` — calls RequestDefender.defend() before delegating
- `RequestDefender` interface with `CompositionDefender` (multiple) and `EmptyDefender` (no-op)

### Builders (fluent configuration)
- `ServerBuilderImpl` — creates SocketDataServer from State (logger, serverSocketFactory, clientFactory)
- `RouterBuilderImpl` — wraps routes with HandlerGuard, registers middleware, creates Router
- `ServerRunnerImpl` — orchestrates: build server → build router → start. Status: None → Starting → Started → Stopping → Stopped

### Built-in Handlers
- `PingHandler` — responds Pong to Ping
- `EchoIteratorHandler` — creates RemoteIterator for testing

### Resources
- `RemoteDdlTableJar` interface / `RemoteDdlTableJarImpl` — sends DdlTableDefinition request via ClientContext

### Middleware
- `Middleware\ClientContext` — injects clientContext into request attributes
- Middleware topologically sorted by before/after/depends, applied at Router.onStart()

## Bootstrap

Provides BaseBootstrap, WebBootstrap, WorkerBootstrap, CliBootstrap, ClusterBootstrap, SetupBootstrap.
WorkerBootstrap registers routes (Ping, EchoIterator, IteratorContinue) and configures builders.

## DI Configuration
- `diconfig.php` — aliases: ClientHandler→Impl, DataServer→Socket, ServerBuilder→Impl, RemoteDdlTableJar→Impl
- `diconfig_worker.php` — named singletons: `dataServerRunner:default`, `dataServerBuilder:default`, `dataRouterBuilder:default`

## Client Connection Flow
1. Client connects → SocketDataServer.accept()
2. ClientHandlerImpl created
3. **OAuth handshake**: first message MUST be AccessToken request
4. StreamChannel + Dispatcher initialized
5. Dispatcher.run() loop: receive → route → middleware → handler → send response
6. Loop until client closes or timeout

## Gotchas

- **Routes must be registered before start**: throws Error if added after Router.onStart()
- **OAuth token required first**: ClientHandlerImpl strictly expects AccessToken as first message
- **WeakReferences clean up silently**: accessing GC'd dispatcher/handler throws ClientHandlerException
- **Middleware applied at start, not per-request**: stack is static after Router.onStart()
- **TimeoutQueue ~1s accuracy**: EventLoop.repeat(1) granularity
- **Builders frozen after start**: tuneConfig() throws if ServerRunner already started
- **Request handlers are synchronous**: use Amp primitives (Future, async()) for async work within handlers
