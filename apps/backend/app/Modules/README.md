# Backend modules

Each directory is one business module of the modular monolith. A module owns
its data and exposes behavior to other modules only through application
contracts (actions, queries) or domain events.

## Layers

Create only the layers and folders a module needs.

```
<Module>/
├── Domain/           Models, Events, Enums, Exceptions, Services
├── Application/      Actions, DTOs, Queries, Handlers
├── Infrastructure/   Persistence, Integrations, Providers (the module's service provider)
└── Presentation/     Http/Controllers, Http/Requests, Http/Resources, Http/routes.php, Policies
```

Tests live in the suites under `tests/` (Unit, Feature, Integration, Security),
in a folder named after the module.

## Modules

| Module | Responsibility | Status |
| ------ | -------------- | ------ |
| [Identity](Identity/README.md) | Users, login, MFA, sessions | Days 4-5 |
| [Tenancy](Tenancy/README.md) | Organizations, workspaces, projects, membership | Days 4-7 |
| [Platform](Platform/README.md) | SaaS administration, configuration, health checks | Health check implemented |
| [Framework](Framework/README.md) | Framework versions and requirements | Days 8-10 |
| [Compliance](Compliance/README.md) | Assessments and requirement responses | Days 11-12 |
| [Assessment](Assessment/README.md) | Assessment workflows and reviews | Days 11-12 |
| [Evidence](Evidence/README.md) | Documents and evidence lifecycle | Days 13-14 |
| [Assets](Assets/README.md) | Asset inventory, ownership, scope | Days 15-16 |
| [Scanning](Scanning/README.md) | Scan authorization, orchestration, execution | Days 17-20 |
| [Findings](Findings/README.md) | Technical security observations | Day 21 |
| [Remediation](Remediation/README.md) | Remediation tasks and verification | Day 21 |
| [Audit](Audit/README.md) | Security and business audit events | Days 22-23 |
| [Reporting](Reporting/README.md) | Compliance and technical reports | Days 22-23 |
| [Risk](Risk/README.md) | Risk analysis and acceptance | Planned |
| [Integration](Integration/README.md) | External providers and APIs | Later |
| [Billing](Billing/README.md) | Plans, subscriptions, usage | Later |

The dependency rules between modules are in [WORKS.md](../../../../WORKS.md).
To add a module, follow [CONTRIBUTING.md](../../../../CONTRIBUTING.md).
