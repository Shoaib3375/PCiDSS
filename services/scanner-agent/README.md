# SecureScope scanner agent

Go agent that will run on customer hosts to collect approved configuration
data and run allowlisted checks. It is an **optional prototype**: the
compliance application does not depend on it, and it is not a release blocker
for v0.1.0.

The agent must never become a remote administration tool. It will not run
unrestricted shell commands.

## Current state

This build only validates its configuration:

```sh
go run ./cmd/agent -version
SECURESCOPE_API_URL=https://securescope.example.com go run ./cmd/agent -check-config
```

| Setting | Required | Rules |
| ------- | -------- | ----- |
| `SECURESCOPE_API_URL` | Yes | HTTPS only; no credentials, query or fragment in the URL. |
| `SECURESCOPE_HEARTBEAT_INTERVAL` | No | Go duration between `10s` and `1h`. Default `60s`. |

Exit codes: `0` success, `1` invalid configuration, `2` usage error, `3` the
agent runtime is not implemented yet. Logs are JSON on stderr (`log/slog`).

Registration, heartbeats, approved checks and result submission are not
implemented. The module path `github.com/securescope/securescope/services/scanner-agent`
is a placeholder until the public repository URL is known.

## Development

```sh
cd services/scanner-agent
go vet ./...
go test ./...
go build -o bin/securescope-agent ./cmd/agent
```

CI also runs the tests with `-race`. `go.mod` sets the minimum language
version to Go 1.25; CI builds with Go 1.27.

## Planned structure

Packages are added as features land (see
[docs/architecture/SCANNER_ARCHITECTURE.md](../../docs/architecture/SCANNER_ARCHITECTURE.md)):

```
cmd/agent/           entry point
internal/config/     configuration loading and validation (implemented)
internal/version/    build information (implemented)
internal/identity/   agent identity and credentials
internal/registration/
internal/transport/  HTTPS client; mutual TLS for managed deployments
internal/heartbeat/
internal/collector/  system, packages, firewall, ssh
internal/checks/     allowlisted checks only
internal/jobs/       signed, expiring jobs with replay protection
internal/telemetry/  size-limited structured results
internal/security/
pkg/contracts/       shared result formats (see packages/scanner-contracts)
```

## Required safeguards before the agent runs real checks

Unique agent identity, credential rotation, signed and expiring jobs, replay
protection, allowlisted checks, revocation, a secure update mechanism, no
unrestricted shell commands, telemetry size limits, and tenant identity
verification.
