# ADR-011: Isolated scanner execution

- **Status:** Accepted
- **Date:** 2026-12-22

## Context

Running scanning tools on behalf of customers can be abused: a scanner could be pointed at third-party systems, at internal networks (SSRF) or at cloud metadata endpoints, or be used to run arbitrary commands.

## Decision

Scans run only in isolated scanner workers, never from HTTP controllers or the web application. A scan starts only after asset ownership, authorization and scope are verified, and target addresses are revalidated at execution time. Workers run as unprivileged users in isolated containers with resource limits, a network policy, a tool allowlist and restricted egress, and without access to the application database, internal management interfaces or cloud metadata endpoints. There is no generic command execution API.

## Consequences

- The `scanner-worker` container is deferred and `services/scan-worker` is a placeholder; public customers cannot run scans until these controls exist.
- Production needs a separate worker network and a restricted scan egress path ([SYSTEM_ARCHITECTURE.md](../architecture/SYSTEM_ARCHITECTURE.md#network-segmentation)).
- Every scan authorization and execution is logged.
- Results reach the application only in the normalized result format, through scanner adapters ([SCANNER_ARCHITECTURE.md](../architecture/SCANNER_ARCHITECTURE.md)).

## Alternatives considered

- **Running scanning tools from the Laravel application:** rejected by dependency rule 5 in `work.md` 4.1, which forbids invoking external scanning tools from HTTP controllers.
