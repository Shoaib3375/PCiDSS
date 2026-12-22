# Security architecture

SecureScope stores sensitive customer security information: evidence documents, scan results, findings and audit history. Because it is a security product, its own security posture is fundamental to its credibility. Security is layered: identity and authorization, tenant isolation, API controls, database and storage protection, isolated scanning, a restricted agent, an append-only audit trail and safe operations. This document lists the controls already in place, the planned security layers, the threat model, the scanning and agent safeguards, the evidence storage and audit design, and how SecureScope relates to PCI DSS itself. It condenses sections 7.3, 8.2, 9 and 15 of `work.md`. To report a vulnerability, follow [SECURITY.md](../../SECURITY.md).

**Status:** Implemented: correlation IDs, error-disclosure rules, API rate limiting, closed CORS, security headers at nginx, a non-root nginx container, separate `edge` and `data` networks and a non-superuser database role. Planned: authentication and MFA, RBAC, tenant isolation with RLS, evidence storage and upload checks, scanning safeguards, agent safeguards and the audit trail.

## Controls in place

| Control | Implementation |
| --- | --- |
| Correlation IDs | Every response carries `X-Correlation-ID`. A client-supplied value is accepted only if it is a valid UUID; otherwise the backend generates a UUIDv7. The ID is added to Laravel Context, so it appears in logs and travels with queued jobs. |
| Error disclosure | 5xx responses never include exception messages or stack traces unless `APP_DEBUG=true`. Standard 4xx errors use fixed messages, so internal details such as model class names are not exposed. |
| Rate limiting | Laravel limiter `api`: 120 requests per minute per authenticated user or client IP; the health route is exempt so a Redis outage still reports 503. nginx passes the real client address over FastCGI, so no trusted-proxy configuration is needed. |
| CORS | Closed by default (`CORS_ALLOWED_ORIGINS` is empty); the SPA is served from the same origin. |
| Response headers | nginx sends `X-Content-Type-Options`, `X-Frame-Options` and `Referrer-Policy`. |
| Non-root containers | nginx uses `nginxinc/nginx-unprivileged:1.30-alpine`, and the backend and frontend development containers run as the host user's UID/GID (`HOST_UID`/`HOST_GID`), never as root. Non-root users for every production image are part of [production hardening](../deployment/README.md). |
| Network split | Compose networks `edge` (nginx, frontend, backend) and `data` (backend, backend-init, queue-worker, scheduler, postgres, redis); nginx and the frontend cannot reach PostgreSQL or Redis. Redis requires a password and is not published; PostgreSQL is published on `127.0.0.1` only. |
| Database role | The application connects as a NOSUPERUSER, NOBYPASSRLS role; CONNECT is revoked from PUBLIC; the `postgres` superuser is used only by the init script. |
| Safe defaults | Destructive database commands are prohibited in production; tests refuse to run against a database whose name does not end in `_testing`. |
| Agent configuration | The agent accepts only an HTTPS API URL without embedded credentials. |
| Dependency updates | Dependabot for GitHub Actions, Composer, npm, Go modules, Dockerfiles and Compose. |

## Security layers

| Layer | Planned controls | In place today |
| --- | --- | --- |
| Identity | MFA, secure sessions, password protection | None (Identity milestone) |
| Authorization | RBAC, resource-level policies | None (days 4-5) |
| Tenant isolation | Scoped queries, PostgreSQL RLS | Application role without BYPASSRLS |
| API | Rate limits, validation, CSRF protection | Rate limits, standard validation error format |
| Database | Encryption, restricted roles, backups | Restricted application role |
| Storage | Encryption, signed URLs, file validation | None (evidence milestone) |
| Scanning | Authorization, sandboxing, egress restrictions | None |
| Messaging | Authenticated brokers, idempotency | Password-protected Redis on the `data` network |
| Audit | Append-only records, integrity verification | None |
| Infrastructure | Firewall, TLS, patching | Network split and security headers in development |
| Operations | Incident response, recovery testing | None |

## Threat model

| Threat | Main mitigation | Status |
| --- | --- | --- |
| Cross-tenant data exposure | Tenant isolation tests and RLS | Planned (days 6-7) |
| Malicious evidence upload | Malware inspection and quarantine | Planned |
| Scanner abuse | Strict scope and isolated execution | Planned |
| Stolen agent credentials | Revocation and credential rotation | Planned |
| Unauthorized administrative access | MFA and privileged access controls | Planned |
| Queue message tampering | Authentication and payload validation | Partly: Redis password, `data` network only |
| Audit log alteration | Restricted writes and integrity checks | Planned |
| SSRF | Destination validation and network egress restrictions | Planned |
| Supply-chain compromise | Dependency and container scanning | Partly: Dependabot updates |
| Backup compromise | Encryption and separate access controls | Planned |

How to update the threat model: [docs/security](../security/README.md).

## Scanning safety

These controls must be in place before public customers can run scans ([ADR-011](../adr/0011-isolated-scanner-execution.md)):

- Scan only customer-authorized assets.
- Verify domain and IP ownership.
- Block private, loopback, link-local and cloud metadata addresses unless a specifically authorized private-network connector is used.
- Revalidate DNS and resolved IPs at execution time.
- Protect against DNS rebinding and redirects into prohibited networks.
- Apply concurrency, bandwidth and timeout limits.
- Run scanners as unprivileged users in isolated containers.
- Disable unnecessary network access.
- Never expose a generic arbitrary command execution API.
- Keep a complete scan authorization and execution log.

OWASP ZAP and other active tools use safe configurations, defined targets and explicit authorization. The scanner design is in [SCANNER_ARCHITECTURE.md](SCANNER_ARCHITECTURE.md).

## Agent safeguards

The Go agent must never become a remote administration tool. Required safeguards: a unique agent identity; credential rotation; signed and expiring jobs; replay protection; allowlisted checks; agent revocation; a secure update mechanism; no unrestricted shell commands; telemetry size limits; tenant identity verification.

## Evidence storage

Files go to S3-compatible object storage ([ADR-009](../adr/0009-s3-compatible-evidence-storage.md)), and PostgreSQL holds only their metadata. Object keys are opaque and never derived from customer-provided filenames.

```text
securescope-storage/
│
├── organizations/
│   └── {organization_uuid}/
│       ├── evidence/
│       │   └── {evidence_uuid}/
│       ├── reports/
│       ├── scan-results/
│       └── attachments/
│
├── quarantine/
├── temporary/
└── system-reports/
```

Upload workflow:

1. Authenticate the uploader.
2. Verify organization membership.
3. Verify assessment and project access.
4. Validate the file extension and actual content type.
5. Apply file-size limits.
6. Scan the file for malware.
7. Inspect it for unexpected sensitive payment data.
8. Store the object encrypted.
9. Compute the content hash.
10. Record the upload metadata.
11. Request evidence review.

Uploaded files never execute or render as trusted application content. Downloads use short-lived signed URLs, generated only after authorization. SHA-256 hashes support integrity checks, but a hash does not prove that evidence is authentic.

## Audit trail

Audit events are append-only from the application's perspective. Example event:

```json
{
  "event_id": "uuid",
  "organization_id": "uuid",
  "actor_id": "uuid",
  "action": "evidence.approved",
  "resource_type": "evidence",
  "resource_id": "uuid",
  "occurred_at": "2026-12-21T12:00:00Z",
  "correlation_id": "uuid",
  "metadata": {
    "assessment_id": "uuid"
  }
}
```

Planned controls: restricted database write permissions; separate permissions for audit event storage; tamper-evident hash chaining or periodic signed checkpoints; audit exports; tracking of administrative actions; retention policies; access monitoring.

Audit metadata never contains passwords, tokens, cardholder data or sensitive file contents, and ordinary application logs never contain secrets, access tokens or sensitive customer content.

## SecureScope and PCI DSS

- SecureScope helps customers manage their PCI DSS obligations. It may itself enter a customer's PCI DSS scope, depending on its architecture, its access and its impact on the security of the cardholder data environment.
- The platform is not designed to receive payment card data. It manages security metadata, evidence and assessment workflows, not payment transactions.
- Implementing PCI-related controls does not make the product PCI DSS certified.
- SecureScope's own scanners do not replace the Approved Scanning Vendor (ASV) scans required by PCI DSS Requirement 11.3.2 ([SCANNER_ARCHITECTURE.md](SCANNER_ARCHITECTURE.md#asv-distinction)).
- The framework engine must support the defined and customized approaches, compensating control documentation and targeted risk analysis. Links to the PCI SSC guidance are in [docs/compliance](../compliance/README.md).
