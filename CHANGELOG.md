# Changelog — `flyokai/data-service`

> User docs → [`README.md`](README.md) · Agent quick-ref → [`CLAUDE.md`](CLAUDE.md) · Agent deep dive → [`AGENTS.md`](AGENTS.md)

All notable changes to this package will be documented here.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html) once 1.0 is tagged.

> Until 1.0, the only Composer constraint that resolves is `dev-dev`.

## [Unreleased]

### Added
- INFO-level logging of which request handlers the data server dispatched to. The
  `Router` names the routed handler (unwrapped from its `HandlerGuard` delegator) the
  first time a client session dispatches a given request class, logs before dispatch so
  a handler that never returns still leaves its name in the log, and reports an `ERROR`
  naming the handler when one throws -- the dispatcher only logged the bare message.
  `IteratorContinue` fires once per streamed row, so every dispatch is counted rather
  than logged, and the per-handler tally (invocation count + total wall time) is written
  out with the "session ended" line. Every dispatch is still logged individually at
  DEBUG under `zend.assertions=1`.
- INFO-level logging of data-server client sessions: connect, authentication
  (with `oauth_client_id`), request count and disconnect duration. The previous
  per-connection logging was `assert()`-wrapped and therefore compiled out
  entirely under `zend.assertions=-1`, leaving production deployments with no
  visibility into data-service usage.
- Initial public-style README and FORK notes (where applicable).
- Doc-contract header on every doc file.

### Changed
- Author email in `composer.json` updated to `sergey@flyokai.com`.
- Copyright in `LICENSE` updated to `Flyokai <sergey@flyokai.com>`.
