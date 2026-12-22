# ADR-008: Go scanner agent

- **Status:** Proposed
- **Date:** 2026-12-22

## Context

Host configuration collection (system settings, packages, firewall, SSH) needs software running on customer hosts. An agent inside customer infrastructure is a sensitive component and must never become a remote administration tool. `work.md` marks this decision as Planned and makes the agent optional for the first month.

## Decision

An independent agent written in Go, `securescope-agent`, lives in `services/scanner-agent`. It talks to the SecureScope agent API over HTTPS (mutual TLS later for managed deployments), registers, sends heartbeats, runs only allowlisted checks from signed, expiring jobs and returns structured results. During the first month it is an optional prototype: the compliance application does not depend on it, and it is not a release blocker for v0.1.0-alpha.

## Consequences

- A skeleton exists with the flags `-version` and `-check-config`, configuration from `SECURESCOPE_API_URL` (required, HTTPS only, no credentials in the URL) and `SECURESCOPE_HEARTBEAT_INTERVAL` (default `60s`, allowed `10s` to `1h`), and JSON logs through `log/slog`. Registration, heartbeat and checks are not implemented.
- The project maintains a Go toolchain: Go 1.27 in CI, `go.mod` minimum `go 1.25`. CI runs vet, tests with the race detector and a build.
- The module path `github.com/securescope/securescope/services/scanner-agent` is a placeholder until the public repository URL is known.
- The safeguards in [SECURITY_ARCHITECTURE.md](../architecture/SECURITY_ARCHITECTURE.md#agent-safeguards) must exist before the agent is used in production.
- `work.md` 8.1 uses `services/scanner/`; the repository follows section 17 and uses `services/scanner-agent/`.

## Alternatives considered

None are recorded in the architecture plan.
