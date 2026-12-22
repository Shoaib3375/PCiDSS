# Security Policy

SecureScope stores sensitive security information about the organizations that use it. Report vulnerabilities privately, as described below, so they can be fixed before details become public.

## Supported versions

SecureScope is pre-release software. Until v0.1.0 is released, only the `main` branch is supported and receives security fixes. This policy will be updated with that release.

| Version | Supported |
| --- | --- |
| `main` | Yes |
| Other branches, tags and forks | No |

## Reporting a vulnerability

Do not report vulnerabilities in public issues, discussions or pull requests.

1. Open the SecureScope repository on GitHub and select the **Security** tab.
2. Select **Report a vulnerability** and complete the private report form.

This option appears only after a maintainer enables private vulnerability reporting in the repository settings. If it is missing, open an issue that asks the maintainers for a private contact channel, and leave out all vulnerability details.

## What to include

- The affected component (backend, frontend, scanner agent, infrastructure or CI) and the commit or version.
- A description of the issue and its impact, for example cross-tenant data access, authentication bypass or SSRF.
- Steps to reproduce, a proof of concept, and any configuration needed.
- Whether the issue is already public or being exploited.
- Whether and how you want to be credited.

Use synthetic data only. Reports must not contain real cardholder data, real customer data, credentials or other secrets. If a report involves payment data handling, use published test card numbers.

## What to expect

These are goals for a pre-release project, not guarantees.

- Acknowledgment within 5 business days.
- Status updates as the report moves through triage, fix and release.
- Coordinated disclosure: the maintainers agree on a disclosure date with you, publish a GitHub security advisory once a fix is available, and credit you if you want.

## Scope

In scope: code and configuration in this repository, including the backend, frontend, scanner agent, Docker Compose and infrastructure files, scripts and CI workflows. Examples:

- Cross-tenant data access, or organization switching that bypasses membership checks
- Flaws in authentication, sessions, MFA or authorization
- Scans that reach targets outside the authorized scope, including through SSRF, DNS rebinding or redirects into internal networks
- Unsafe handling of evidence uploads, storage or downloads
- Audit events that can be changed or deleted through application APIs
- Agent impersonation, replayed jobs or use of revoked agent credentials
- Secrets or sensitive data exposed in logs, API responses or error output
- Any path through which SecureScope accepts or keeps cardholder data. SecureScope must never receive cardholder data.

Out of scope:

- Testing any system you do not own or are not authorized to test. Use your own local installation; there is no managed Cloud service yet.
- Denial-of-service testing, social engineering and physical attacks.
- Vulnerabilities in third-party dependencies without a SecureScope-specific impact. Report those to the upstream project.

## Security design

The security layers, threat model and planned controls are described in [docs/architecture/SECURITY_ARCHITECTURE.md](docs/architecture/SECURITY_ARCHITECTURE.md).
