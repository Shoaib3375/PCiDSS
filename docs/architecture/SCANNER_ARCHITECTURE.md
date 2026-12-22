# Scanner architecture

The security assessment side of SecureScope runs authorized technical checks against customer assets and turns the results into normalized findings. A scan starts only after asset ownership, authorization and scope are verified. It runs in an isolated scanner worker, never in an HTTP controller, and each tool's output passes through an adapter into one internal result format. An optional Go agent will later collect approved configuration from customer hosts. Scanner results are technical observations; only an authorized assessment workflow decides whether a PCI DSS requirement is met. This document condenses sections 7 and 8 of `work.md`.

**Status:** Implemented: a Go skeleton of the agent (`securescope-agent`) that loads and validates its configuration, reports its version and writes JSON logs; registration, heartbeat and checks are not implemented. `services/scan-worker`, `services/report-worker` and `packages/scanner-contracts` are placeholders, and the Assets, Scanning and Findings modules contain only READMEs. Planned: asset inventory and scope (days 15-16), TLS and HTTP checks (days 17-18), Trivy and result normalization (days 19-20), findings and remediation (day 21), and the full agent (v0.3.0 milestone).

## Repository layout

| Path | Purpose | Status |
| --- | --- | --- |
| `services/scanner-agent/` | Go host agent | Skeleton |
| `services/scan-worker/` | Isolated scan execution | Placeholder |
| `services/report-worker/` | Report worker | Placeholder |
| `packages/scanner-contracts/` | Shared scanner contracts | Placeholder |
| `apps/backend/app/Modules/` (Assets, Scanning, Findings) | Inventory and scope, scan orchestration, findings | README only |

`work.md` 8.1 places the agent in `services/scanner/`, and its Compose example builds `./services/scanner`. The repository uses the names from `work.md` section 17 instead.

## Execution pipeline

```text
Customer registers an asset
        |
        v
Ownership and authorization verification
        |
        v
Scan scope validation
        |
        v
Scan job orchestrator
        |
        v
Isolated scanner worker
(resource limits · network policy · tool allowlist)
        |
        v
Normalized scan results
        |
        v
Findings · evidence · remediation
```

## Scanners

| Scanner | Purpose | MVP |
| --- | --- | --- |
| TLS checker | Certificate and TLS configuration | Yes |
| HTTP checker | Security headers and HTTPS | Yes |
| Trivy | Container and dependency vulnerabilities | Yes |
| OWASP ZAP | Authorized web application testing | Limited |
| Nmap | Authorized network discovery | Later |
| Go agent | Host configuration collection | Later |

The v0.1.0-alpha launch criteria (`work.md` 19.1) require working TLS and HTTP checks and the Trivy integration; ZAP's limited MVP scope is not among them.

## Result normalization

Each tool produces a different format, so adapters convert raw output into one internal format:

```json
{
  "schema_version": "1.0",
  "scan_id": "uuid",
  "asset_id": "uuid",
  "scanner": "trivy",
  "observed_at": "2026-12-21T12:00:00Z",
  "findings": [
    {
      "external_id": "CVE-example",
      "title": "Example vulnerability",
      "severity": "high",
      "component": "example-package",
      "version": "1.0.0",
      "recommendation": "Update to a fixed version"
    }
  ]
}
```

The values are placeholders; `CVE-example` is not a real CVE.

```text
Scanner Adapter
   |
   +-- TrivyAdapter
   +-- ZAPAdapter
   +-- TLSAdapter
   +-- HostAgentAdapter
   +-- ASVReportAdapter
```

Raw scanner output that is needed for troubleshooting or evidence is kept in restricted storage.

## Safety

No public customer can run a scan until the scanning safety controls are in place: authorized assets only, verified domain and IP ownership, blocked private and cloud metadata addresses, DNS revalidation at execution time, resource limits, unprivileged isolated containers and a complete authorization and execution log. The full list is in [SECURITY_ARCHITECTURE.md](SECURITY_ARCHITECTURE.md#scanning-safety), and the decision is [ADR-011](../adr/0011-isolated-scanner-execution.md). Scanner workers must not have unrestricted access to the application database, internal management interfaces or cloud metadata endpoints.

## ASV distinction

SecureScope's scanners provide technical assessment and vulnerability management. They cannot satisfy the external vulnerability scans that PCI DSS Requirement 11.3.2 assigns to a PCI SSC Approved Scanning Vendor (ASV), whatever tools they run (Nmap, ZAP or others). SecureScope instead plans ASV report ingestion (the `ASVReportAdapter`), verification metadata, scheduling and remediation tracking.

## Go agent

The agent collects approved endpoint configuration from customer hosts. It is an independent component and must never become a remote administration tool. For the first month it is an optional prototype: the compliance application does not depend on it, and it is not a release blocker for v0.1.0-alpha ([ADR-008](../adr/0008-go-scanner-agent.md)).

### Current skeleton

| Item | Value |
| --- | --- |
| Binary | `securescope-agent` |
| Flags | `-version`, `-check-config` |
| `SECURESCOPE_API_URL` | Required; HTTPS only; no credentials in the URL |
| `SECURESCOPE_HEARTBEAT_INTERVAL` | Default `60s`; allowed range `10s` to `1h` |
| Logging | JSON through `log/slog` |
| Module path | `github.com/securescope/securescope/services/scanner-agent`, a placeholder until the public repository URL is known |
| Toolchain and CI | Go 1.27 in CI, `go.mod` minimum `go 1.25`; CI runs vet, tests with the race detector and a build |

### Target layout

From `work.md` 8.1, with the root renamed to `services/scanner-agent/`:

```text
services/scanner-agent/
├── cmd/agent/main.go
├── internal/
│   ├── identity/    registration/    transport/    heartbeat/
│   ├── collector/   (system/, packages/, firewall/, ssh/)
│   ├── checks/      jobs/            telemetry/
│   └── config/      security/
├── pkg/contracts/
├── tests/
├── Dockerfile
└── go.mod
```

### Communication and lifecycle

The agent uses HTTPS; mutual TLS can be introduced for managed agent deployments.

```text
SecureScope agent (customer infrastructure)
   |  registration · heartbeat · approved checks · structured results
   v
SecureScope agent API --> job validation --> result processing --> security findings
```

```text
Unregistered --> Registration Pending --> Registered --> Active
                                                          |
                                                          +--> Offline
                                                          +--> Revoked
```

The required safeguards (unique identity, credential rotation, signed and expiring jobs, replay protection, allowlisted checks, revocation, secure updates, no shell commands, telemetry limits, tenant verification) are listed in [SECURITY_ARCHITECTURE.md](SECURITY_ARCHITECTURE.md#agent-safeguards).
