# Security documentation

This directory collects security material that does not belong in the architecture documents: threat model analyses and evidence that the security requirements are tested.

- Security architecture, controls in place, the threat model and safeguards: [SECURITY_ARCHITECTURE.md](../architecture/SECURITY_ARCHITECTURE.md)
- Reporting a vulnerability and the disclosure policy: [SECURITY.md](../../SECURITY.md)
- Tenant isolation: [TENANCY_ARCHITECTURE.md](../architecture/TENANCY_ARCHITECTURE.md)
- Scanner and agent design: [SCANNER_ARCHITECTURE.md](../architecture/SCANNER_ARCHITECTURE.md)

## Threat model updates

The threat model table is kept in [SECURITY_ARCHITECTURE.md](../architecture/SECURITY_ARCHITECTURE.md#threat-model). Update it in the same pull request as any change that adds or alters an attack surface, for example a new endpoint group, integration, scanner, upload path or agent capability, or a change to authentication, tenancy or storage. A longer analysis goes in this directory as its own document, linked from the table. Security decisions with lasting effect are also recorded as [ADRs](../adr/README.md).

## Security test evidence

- Automated security tests live in `apps/backend/tests/Security`. `work.md` section 16 plans the groups `TenantIsolation`, `Authorization`, `SSRF`, `UploadSecurity` and `AgentSecurity`. The agent's tests live with the Go module in `services/scanner-agent`. CI runs both.
- The table below tracks the minimum acceptance tests from `work.md` section 16. When a test lands, replace "Not yet" with the path of the test that proves the requirement.
- Summaries of manual reviews or penetration tests may be added here once the issues they found are fixed. Never commit secrets, customer data or details of unfixed vulnerabilities.

| Acceptance test | Covered by |
| --- | --- |
| Organization A cannot access Organization B's records | Not yet |
| Organization switching cannot bypass membership checks | Not yet |
| An expired or revoked agent cannot submit results | Not yet |
| An unauthorized scan target is rejected | Not yet |
| Scanner redirects cannot reach prohibited internal networks | Not yet |
| Evidence approvals retain reviewer identity and history | Not yet |
| Framework versions cannot silently change existing assessments | Not yet |
| Failed queue jobs cannot create duplicate findings | Not yet |
| Risk acceptance requires authorization and an expiry policy | Not yet |
| Audit events cannot be silently overwritten through ordinary application APIs | Not yet |
