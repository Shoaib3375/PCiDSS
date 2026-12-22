# SecureScope Mission

SecureScope is an open-source platform for PCI DSS compliance management and security assessment. It is planned as a self-hosted Community Edition and a managed Cloud Edition, both built from one codebase under the [Apache License 2.0](LICENSE).

## Mission

Help organizations manage their PCI DSS obligations in one place: scope and run assessments, collect and review evidence, analyze gaps, and connect authorized technical security checks to findings and remediation. Every decision keeps a complete history that reviewers and auditors can follow.

## Three systems

| System | Covers |
| --- | --- |
| Compliance management | PCI DSS requirements, assessments, evidence, gap analysis, risk and remediation |
| Security assessment | Asset inventory, authorized security checks, vulnerability integrations and findings |
| SaaS platform | Organizations, subscriptions, permissions, tenant isolation, cloud hosting and platform administration |

## System boundaries

| Component | Responsibility |
| --- | --- |
| SecureScope Core | Business logic and workflows |
| Compliance Engine | Framework and assessment lifecycle |
| Assessment Engine | Technical checks and observations |
| Scanner Workers | Execution of authorized scanning jobs |
| Agent | Collection of approved endpoint configuration |
| SaaS Control Plane | Tenant provisioning and subscriptions |
| Evidence Storage | Secure storage of evidence and reports |

Technical security observations and compliance assessment decisions stay separate. A scanner can report that MFA appears to be enabled. Only an authorized assessment workflow can decide whether the applicable PCI DSS requirement is adequately satisfied.

## What SecureScope is not

- **Not a payment system.** SecureScope manages security metadata, evidence and assessment workflows, not payment transactions. It is not designed to receive payment card data and must never receive, store or process cardholder data.
- **Not a certification.** SecureScope helps organizations manage PCI DSS obligations; it does not certify compliance. The product is not automatically PCI DSS certified because it implements PCI-related controls. Depending on its architecture, access and impact on the security of a cardholder data environment, it may fall within a customer's PCI DSS scope.
- **Not an Approved Scanning Vendor (ASV).** Built-in scans provide technical assessment and vulnerability management. They do not satisfy the external ASV scanning requirement (PCI DSS Requirement 11.3.2). SecureScope plans ASV report ingestion, verification metadata, scheduling and remediation tracking instead.
- **Not a single compliance score.** Assessment completion and control implementation status are separate, explainable metrics. Neither is presented as a certification or as a formal compliance percentage without clear qualification.

## Editions

Community and Cloud are one product with different deployment configuration and entitlements, not two codebases.

| Edition | Characteristics |
| --- | --- |
| Community | Docker installation, local configuration, self-managed database and storage, local users and organizations, open integrations |
| Cloud | Managed hosting, tenant provisioning, subscription billing, managed backups, cloud notifications, usage metering |

## Engineering priorities

1. **Correctness and tenant isolation:** secure data boundaries, reliable assessment history, framework versioning and audit integrity.
2. **Working compliance workflows:** requirements, assessments, evidence and review processes.
3. **Useful security automation:** authorized scans, normalized findings and remediation.
4. **Commercial SaaS operations:** managed hosting, subscriptions, usage metering and enterprise integrations.

## Core principle

SecureScope is a compliance management platform first, a security assessment platform second, and a managed SaaS business third. All three share one coherent domain model.

## Related documents

- [ARCHITECTURE.md](ARCHITECTURE.md): system overview and technology choices
- [WORKS.md](WORKS.md): implementation rules for contributors and AI coding agents
- [ROADMAP.md](ROADMAP.md): 30-day plan and proposed milestones
- [CONTRIBUTING.md](CONTRIBUTING.md) and [SECURITY.md](SECURITY.md): how to contribute and how to report vulnerabilities
- PCI SSC resources: [PCI DSS](https://www.pcisecuritystandards.org/standards/pci-dss/), [Document Library](https://www.pcisecuritystandards.org/document_library/), [Approved Scanning Vendors](https://www.pcisecuritystandards.org/assessors_and_solutions/approved_scanning_vendors/), [ASV scan FAQ](https://www.pcisecuritystandards.org/faqs/1234/)
