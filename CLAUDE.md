# flyokai/data-service

> User docs → [`README.md`](README.md) · Agent quick-ref → [`CLAUDE.md`](CLAUDE.md) · Agent deep dive → [`AGENTS.md`](AGENTS.md)

Socket-based async service layer with channel dispatching, OAuth auth, request routing, and middleware.

See [AGENTS.md](AGENTS.md) for detailed module knowledge.

## Quick Reference

- **Server**: `SocketDataServer` listens on sockets, creates ClientHandler per connection
- **Auth**: First message must be `AccessToken` request (OAuth handshake)
- **Routing**: `Router` maps request class → handler, with middleware stack
- **Builders**: ServerBuilder → RouterBuilder → ServerRunner (fluent, frozen after start)
- **DI named singletons**: `dataServerRunner:default`, `dataServerBuilder:default`, `dataRouterBuilder:default`
