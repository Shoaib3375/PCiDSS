# **SecureScope — Complete System Architecture Plan**



Open-source + SaaS

30-day MVP target

Architecture v1.0



**Project:** SecureScope\
**Category:** PCI DSS Compliance Management & Security Assessment Platform\
**License:** Apache License 2.0\
**Backend:** Laravel 13 + PHP 8.4\
**Frontend:** Vue 3 + TypeScript\
**Security Agent:** Go\
**Database:** PostgreSQL\
**Deployment:** Self-hosted + Managed SaaS

The architecture below is designed around one important objective:

**Build a real, working product in 30 days without sacrificing the architecture needed to grow it into an enterprise SaaS platform.**

We will build one shared application codebase, with a modular backend, isolated scanning infrastructure, a versioned compliance engine, and a tenant-aware SaaS foundation.

# **1. Product architecture and boundaries**

SecureScope has three interconnected systems.

**A. Compliance Management**

PCI DSS requirements, assessments, evidence, gap analysis, risk and remediation.

**B. Security Assessment**

Asset inventory, authorized security checks, vulnerability integrations and findings.

**C. SaaS Platform**

Organizations, subscriptions, permissions, tenant isolation, cloud hosting and platform administration.

### **System boundaries**

| System             | Responsibility                          |
| ------------------ | --------------------------------------- |
| SecureScope Core   | Business logic and workflows            |
| Compliance Engine  | Framework and assessment lifecycle      |
| Assessment Engine  | Technical checks and observations       |
| Scanner Workers    | Execute authorized scanning jobs        |
| Agent              | Collect approved endpoint configuration |
| SaaS Control Plane | Tenant provisioning and subscriptions   |
| Evidence Storage   | Secure evidence and report storage      |

An essential design rule: **technical security observations and compliance assessment decisions must remain separate.**

For example, a scanner can report that MFA appears enabled. Only an authorized assessment workflow can determine whether the applicable PCI DSS requirement has been adequately satisfied.

## **2. High-level system architecture**

This is the target architecture, not a requirement to deploy every component independently on day one.

**Customers / Security Teams / Auditors**

**Web Dashboard · API Clients · Go Agents**

**Nginx · TLS · WAF · Rate Limiting**

**Laravel Application — Modular Monolith**

Identity & Tenancy

Compliance Engine

Assessment Engine

Evidence Manager

Asset Inventory

Risk & Remediation

Audit & Reporting

Billing & SaaS

**Asynchronous Processing**

Redis Queues · RabbitMQ when justified · Scheduled Jobs

PostgreSQL

Redis

Object Storage

Isolated Scanner Workers

Shared application architecture with independently isolated execution infrastructure.

### **Architecture pattern**

Use:

- Modular monolith for core business logic.
- Domain-driven module boundaries.
- Event-driven background processing.
- REST API for application communication.
- Separate Go scanner service.
- Object storage for evidence.
- Tenant-aware database architecture.
- Independent deployment configuration for Community and Cloud.

Do not start with microservices. Keep modules internally separated so they can be extracted later.

# **3. Complete technology specification**

| Layer                | Selected technology    |
| -------------------- | ---------------------- |
| Backend framework    | Laravel 13             |
| Language             | PHP 8.4+               |
| Frontend             | Vue 3                  |
| Frontend language    | TypeScript             |
| UI framework         | Tailwind CSS 4         |
| Database             | PostgreSQL             |
| Cache                | Redis                  |
| Queue                | Laravel Queue + Redis  |
| Messaging evolution  | RabbitMQ               |
| Security agent       | Go                     |
| API format           | REST / JSON            |
| API documentation    | OpenAPI                |
| Authentication       | Laravel Sanctum        |
| MFA                  | TOTP, WebAuthn         |
| File storage         | S3-compatible          |
| Scanner integrations | Nmap, Trivy, OWASP ZAP |
| Reverse proxy        | Nginx                  |
| Containers           | Docker                 |
| CI/CD                | GitHub Actions         |
| Metrics              | Prometheus             |
| Dashboards           | Grafana                |
| Logging              | Loki                   |
| Tracing              | OpenTelemetry          |
| Testing              | PHPUnit / Pest, Vitest |

**Important implementation decision:** Laravel Queue with Redis is sufficient for the initial release. RabbitMQ is a later addition for independent scanner workloads, integrations and high-volume event processing. Don't operate two messaging systems without a clear reason.

# **4. Backend module architecture**

The backend should be organized around business domains, not around technical layers alone.

## **4.1 Module dependency map**

```
                    APPLICATION
                         |
       +-----------------+-----------------+
       |                 |                 |
    Identity           Tenancy          Platform
       |                 |                 |
       +-----------------+-----------------+
                         |
                  CORE DOMAINS
                         |
       +-----------------+-----------------+
       |                 |                 |
   Compliance        Assessment          Assets
       |                 |                 |
   Framework           Scanning         Inventory
   Requirements        Scan Jobs        Ownership
   Assessments         Observations      Scope
   Reviews             Findings
       |                 |
       +--------+--------+
                |
          SHARED DOMAINS
                |
       +--------+---------+
       |        |         |
    Evidence   Risk      Audit
       |        |         |
       +--------+---------+
                |
         REPORTING & BILLING
```

### **Module responsibilities**

| Module      | Main responsibility                   |
| ----------- | ------------------------------------- |
| Identity    | Users, login, MFA, sessions           |
| Tenancy     | Organizations, workspaces, membership |
| Platform    | SaaS administration and configuration |
| Framework   | PCI DSS versions and requirements     |
| Compliance  | Assessments and responses             |
| Assessment  | Assessment workflows and reviews      |
| Assets      | Asset inventory and ownership         |
| Scanning    | Scan orchestration and execution      |
| Findings    | Technical security observations       |
| Evidence    | Documents and evidence lifecycle      |
| Risk        | Risk analysis and acceptance          |
| Remediation | Tasks and resolution verification     |
| Audit       | Security and business audit events    |
| Reporting   | Compliance and technical reports      |
| Billing     | Plans, subscriptions and usage        |
| Integration | External providers and APIs           |

### **Module contract**

Each module should have:

```
Module/
├── Domain/
│   ├── Models/
│   ├── Events/
│   ├── Enums/
│   ├── Exceptions/
│   └── Services/
│
├── Application/
│   ├── Actions/
│   ├── DTOs/
│   ├── Queries/
│   └── Handlers/
│
├── Infrastructure/
│   ├── Persistence/
│   ├── Integrations/
│   └── Providers/
│
├── Presentation/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Requests/
│   │   └── Resources/
│   └── Policies/
│
└── Tests/
```

Not every module needs every directory. Keep the implementation proportional to its complexity.

**Dependency rules:**

1. Domain logic must not depend on HTTP controllers.
2. Modules should communicate through explicit application contracts or domain events.
3. Modules must not query another module's internal tables arbitrarily.
4. Tenant authorization must be enforced in application services and data-access boundaries.
5. External scanning tools must never be invoked directly from HTTP controllers.
6. Critical business events must be persisted reliably.

## **4.2 Domain event architecture**

Use domain events to connect workflows without creating tightly coupled modules.

Example:

```
AssessmentSubmitted
       |
       +----> Assessment Review Queue
       |
       +----> Audit Event
       |
       +----> Notification Service

ScanCompleted
       |
       +----> Finding Processor
       |
       +----> Compliance Evidence Mapper
       |
       +----> Risk Engine
       |
       +----> Audit Event
```

For important events, implement a transactional outbox.

```
Database Transaction
    |
    +-- Save business record
    |
    +-- Save outbox event
             |
         Commit
             |
       Outbox Publisher
             |
         Message Queue
             |
       Idempotent Consumer
```

This prevents lost events when a database transaction commits but message publishing fails.

# **5. Database architecture**

Use PostgreSQL with UUID primary keys for externally exposed resources and tenant-owned records.

I recommend UUIDv7 where your framework and database tooling support it.

## **5.1 Database schemas**

Organize database tables logically using PostgreSQL schemas:

```
PostgreSQL
│
├── identity
│   ├── users
│   ├── sessions
│   ├── mfa_methods
│   └── personal_access_tokens
│
├── tenancy
│   ├── organizations
│   ├── memberships
│   ├── workspaces
│   └── invitations
│
├── compliance
│   ├── frameworks
│   ├── framework_versions
│   ├── requirements
│   ├── testing_procedures
│   ├── assessments
│   ├── assessment_responses
│   └── assessment_reviews
│
├── security
│   ├── assets
│   ├── asset_scopes
│   ├── scan_jobs
│   ├── scan_results
│   ├── findings
│   └── vulnerability_references
│
├── evidence
│   ├── evidence_items
│   ├── evidence_versions
│   ├── evidence_reviews
│   └── evidence_mappings
│
├── governance
│   ├── risks
│   ├── risk_acceptances
│   ├── remediation_tasks
│   └── remediation_history
│
├── platform
│   ├── audit_events
│   ├── notifications
│   ├── integrations
│   ├── subscriptions
│   └── usage_records
│
└── infrastructure
    ├── agent_instances
    ├── agent_credentials
    └── agent_heartbeats
```

These are logical schemas, not separate databases. Start with one PostgreSQL cluster.

## **5.2 Core entity relationships**

**Tenant hierarchy**

Organization

Workspace

Project

Assets

Assessments

Findings

Evidence

Risk & Remediation

## **5.3 Important database tables**

The following is the recommended logical model.

| Table                | Important columns                                             |
| -------------------- | ------------------------------------------------------------- |
| organizations        | id, name, slug, status                                        |
| memberships          | organization_id, user_id, role_id                             |
| workspaces           | id, organization_id, name                                     |
| projects             | id, workspace_id, name                                        |
| assets               | id, organization_id, project_id, asset_type, identifier       |
| frameworks           | id, name, publisher                                           |
| framework_versions   | id, framework_id, version, effective_date                     |
| requirements         | id, framework_version_id, code, title                         |
| assessments          | id, organization_id, project_id, framework_version_id, status |
| assessment_responses | assessment_id, requirement_id, response, notes                |
| evidence_items       | id, organization_id, storage_key, hash, classification        |
| evidence_mappings    | evidence_id, requirement_id, assessment_id                    |
| scan_jobs            | id, organization_id, target_id, status                        |
| findings             | id, organization_id, asset_id, severity, status               |
| remediation_tasks    | id, finding_id, assigned_to, due_at                           |
| audit_events         | id, organization_id, actor_id, event_type, occurred_at        |

### **Additional database rules**

- Unique constraints must include the tenant context where appropriate.
- Foreign keys should prevent orphaned records.
- Use indexes for organization, workspace, project, status and timestamps.
- Use JSONB only for variable structured metadata, not as a substitute for relational modeling.
- Partition large audit/event tables when actual volume justifies it.
- Store file metadata in PostgreSQL, not file contents.
- Keep historical framework versions immutable.
- Keep assessment response history, including reviewer decisions.

## **5.4 Tenant isolation strategy**

For Community and Cloud, implement a shared-schema model with organization-level isolation.

Every tenant-owned query must be scoped.

Example:

```
SELECT *
FROM security.findings
WHERE organization_id = :authenticated_organization_id;
```

Implement:

1. Organization context middleware.
2. Membership verification.
3. Tenant-scoped query services.
4. PostgreSQL Row-Level Security as defense in depth.
5. Tenant-aware background job context.
6. Storage namespace isolation.
7. Cross-tenant integration tests.

Never trust an `organization_id` submitted by the frontend. Resolve it from the authenticated user's authorized context.

Background jobs must establish and validate their tenant context independently.

# **6. Compliance engine — detailed architecture**

This is the core intellectual property of SecureScope.

## **6.1 Framework data model**

Build a generic framework engine rather than one that only understands PCI DSS.

```
Framework
    |
    +-- Framework Version
           |
           +-- Requirement
           |      |
           |      +-- Requirement Statements
           |      +-- Testing Procedures
           |      +-- Applicability Notes
           |      +-- Customized Objectives
           |
           +-- Assessment Methodologies
           |
           +-- Evidence Expectations
```

A framework version must preserve the original source and its publication metadata.

For the initial release, implement PCI DSS 4.0.1.

Do not copy copyrighted PCI SSC standard text into a public repository without checking the applicable licensing and permissions. Prefer licensed content, customer-provided data, and independently authored descriptions and mappings.

## **6.2 Assessment lifecycle**

```
Draft
  |
  v
Scope Defined
  |
  v
Assessment In Progress
  |
  v
Evidence Collection
  |
  v
Submitted for Review
  |
  v
Reviewer Assessment
  |
  +------> Needs Changes
  |              |
  |              v
  |        Reassessment
  |
  v
Reviewed
  |
  v
Closed
```

The system must retain the complete history of decisions.

Assessment lifecycle status is different from an individual PCI DSS requirement response.

### **Assessment response model**

Store the following separately:

- Requirement applicability.
- Response status.
- Assessed approach.
- Supporting evidence.
- Assessor notes.
- Review status.
- Remediation reference.
- Decision timestamp.
- Decision maker.

Use configurable framework response options rather than hardcoding one universal list of statuses.

## **6.3 Gap analysis engine**

Calculate progress using explicit, explainable rules.

Example:

```
Total applicable requirements: 100

In place:                  65
Not in place:              15
Not tested:                10
Pending review:             5
Not applicable:             5
```

Display at least two separate metrics:

1. Assessment completion: how much has been assessed.
2. Control implementation status: how many applicable requirements are assessed as implemented.

Never present either metric as a PCI DSS certification or a formal compliance percentage without clear qualification.

## **6.4 Evidence mapping**

A single evidence item may support multiple requirements, and a requirement may require multiple evidence items.

Use a many-to-many mapping table.

Evidence lifecycle:

```
Uploaded
   |
   v
Malware / File Validation
   |
   v
Sensitive Data Inspection
   |
   v
Pending Review
   |
   +----> Rejected
   |
   v
Approved
   |
   v
Expired / Superseded
```

Store SHA-256 hashes for integrity checks, but don't mistake a hash for proof of the evidence's authenticity.

# **7. Security assessment architecture**

This is the other major technical engine.

## **7.1 Assessment execution pipeline**

**Customer registers an asset**

**Ownership and authorization verification**

**Scan scope validation**

**Scan Job Orchestrator**

**Isolated Scanner Worker**

Resource limits · Network policy · Tool allowlist

**Normalized Scan Results**

**Findings · Evidence · Remediation**

## **7.2 Scanner components**

| Scanner      | Purpose                                  | MVP     |
| ------------ | ---------------------------------------- | ------- |
| TLS checker  | Certificate and TLS configuration        | Yes     |
| HTTP checker | Security headers and HTTPS               | Yes     |
| Trivy        | Container and dependency vulnerabilities | Yes     |
| OWASP ZAP    | Authorized web application testing       | Limited |
| Nmap         | Authorized network discovery             | Later   |
| Go agent     | Host configuration collection            | Later   |

### **Scan result normalization**

Different scanning tools produce different formats.

Create a unified internal format:

```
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

This is a normalized format example, not a claim that the example CVE is real.

Build separate adapters:

```
Scanner Adapter
   |
   +-- TrivyAdapter
   +-- ZAPAdapter
   +-- TLSAdapter
   +-- HostAgentAdapter
   +-- ASVReportAdapter
```

Keep scanner-specific raw output in restricted storage when needed for troubleshooting and evidence.

## **7.3 Critical scanning safety architecture**

This part must be implemented before allowing public customers to run scans.

- Only scan customer-authorized assets.
- Verify domain and IP ownership.
- Block private, loopback, link-local and cloud metadata addresses unless a specifically authorized private-network connector is used.
- Revalidate DNS and resolved IPs at execution time.
- Protect against DNS rebinding and redirects into prohibited networks.
- Apply concurrency, bandwidth and timeout limits.
- Run scanners as unprivileged users in isolated containers.
- Disable unnecessary network access.
- Never expose a generic arbitrary command execution API.
- Keep a complete scan authorization and execution log.

OWASP ZAP and other active tools must use safe configurations, defined targets and explicit authorization.

### **Important PCI distinction**

Your own scanner can provide technical assessments and vulnerability management. It cannot claim to satisfy the PCI DSS external ASV scanning requirement merely because it runs Nmap, ZAP or another scanner.

PCI DSS Requirement 11.3.2 specifies an Approved Scanning Vendor for the applicable external vulnerability scans. Build ASV report ingestion, verification metadata, scheduling and remediation tracking instead.&#x20;

[image](https://www.google.com/s2/favicons?domain=https://www.middlebury.edu\&sz=32)

middlebury.edu+1



# **8. Go security agent architecture**

The Go agent is an independent component. It should never become a remote administration tool.

For the first month, make it an optional prototype rather than a dependency of the compliance application.

## **8.1 Agent structure**

```
services/scanner/
│
├── cmd/
│   └── agent/
│       └── main.go
│
├── internal/
│   ├── identity/
│   ├── registration/
│   ├── transport/
│   ├── heartbeat/
│   ├── collector/
│   │   ├── system/
│   │   ├── packages/
│   │   ├── firewall/
│   │   └── ssh/
│   ├── checks/
│   ├── jobs/
│   ├── telemetry/
│   ├── config/
│   └── security/
│
├── pkg/
│   └── contracts/
│
├── tests/
├── Dockerfile
└── go.mod
```

## **8.2 Agent communication**

Use HTTPS initially. Mutual TLS can be introduced for managed agent deployments.

```
Customer Infrastructure
       |
  SecureScope Agent
       |
       +---- Agent Registration
       |
       +---- Heartbeat
       |
       +---- Approved Checks
       |
       +---- Structured Results
       |
       v
SecureScope Agent API
       |
       v
Job Validation
       |
       v
Result Processing
       |
       v
Security Findings
```

### **Agent lifecycle**

```
Unregistered
    |
    v
Registration Pending
    |
    v
Registered
    |
    v
Active
    |
    +----> Offline
    |
    +----> Revoked
```

Required safeguards:

- Unique agent identity.
- Credential rotation.
- Signed and expiring jobs.
- Replay protection.
- Allowlisted checks.
- Agent revocation.
- Secure update mechanism.
- No unrestricted shell commands.
- Telemetry size limits.
- Tenant identity verification.

# **9. Evidence, file storage and audit architecture**

These are particularly important because SecureScope will handle sensitive customer security information.

## **9.1 Object storage architecture**

Use S3-compatible storage.

Suggested storage hierarchy:

```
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

Use opaque object keys rather than customer-provided filenames.

### **Upload workflow**

1. Authenticate the uploader.
2. Verify organization membership.
3. Verify assessment and project access.
4. Validate file extension and actual content type.
5. Apply file-size limits.
6. Scan files for malware.
7. Inspect for unexpected sensitive payment data.
8. Store encrypted objects.
9. Compute content hash.
10. Record upload metadata.
11. Request evidence review.

Never allow uploaded files to execute or render as trusted application content.

Use short-lived signed URLs for downloads and enforce authorization before generating them.

## **9.2 Audit architecture**

Audit events should be append-only from the application's perspective.

Example:

```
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

Implement:

- Restricted database write permissions.
- Separate audit event storage permissions.
- Tamper-evident hash chaining or periodic signed checkpoints.
- Audit exports.
- Administrative action tracking.
- Retention policies.
- Access monitoring.

Avoid placing passwords, tokens, cardholder data or sensitive file contents in audit metadata.

# **10. SaaS architecture — Community versus Cloud**

This is where you should plan for future commercialization.

Do not build two separate products.

Use a shared application with different deployment configurations and entitlements.

## **10.1 Deployment model**

## **SecureScope Core**

Shared Apache 2.0 application

**Community Edition**

- Docker installation
- Local configuration
- Self-managed database
- Self-managed storage
- Local users and organizations
- Open integrations

**Cloud Edition**

- Managed hosting
- Tenant provisioning
- Subscription billing
- Managed backups
- Cloud notifications
- Usage metering

**Shared business logic, separate operational configuration**

## **10.2 SaaS control plane**

The Cloud version should eventually have a separate control plane responsible for managing customer tenants.

```
                 SECURESCOPE CLOUD
                         |
                 SaaS Control Plane
                         |
        +----------------+----------------+
        |                |                |
     Tenant           Billing          Provisioning
     Registry         Service          Service
        |                |                |
        +----------------+----------------+
                         |
                 Tenant Application
                         |
                 Organization Context
                         |
                 SecureScope Core
```

Control plane responsibilities:

- Cloud customer registration.
- Tenant provisioning.
- Subscription management.
- Plan entitlements.
- Usage tracking.
- Tenant suspension and reactivation.
- Cloud resource provisioning.
- Cloud support operations.

The first month does not need a separate control-plane application. Keep these modules in the Laravel application, but enforce clear internal boundaries.

## **10.3 Subscription and entitlement model**

Create feature entitlements instead of scattered subscription conditions.

Example:

```
Plan: Community
    compliance.assessments = enabled
    evidence.storage_limit = configured
    security.scans = limited
    cloud.backups = disabled

Plan: Professional
    compliance.assessments = enabled
    evidence.storage_limit = higher
    security.scans = enabled
    cloud.backups = enabled
    team.collaboration = enabled
```

Never make a feature entitlement a substitute for security authorization.

A customer must not gain access to another tenant's resources simply because they have a higher subscription.

# **11. Frontend architecture**

Use Vue 3, TypeScript, Pinia and Vue Router.

Organize the frontend by product domain.

```
apps/frontend/
│
├── src/
│   ├── app/
│   │   ├── router/
│   │   ├── providers/
│   │   └── layouts/
│   │
│   ├── modules/
│   │   ├── auth/
│   │   ├── organizations/
│   │   ├── workspaces/
│   │   ├── dashboard/
│   │   ├── compliance/
│   │   ├── assessments/
│   │   ├── evidence/
│   │   ├── assets/
│   │   ├── scans/
│   │   ├── findings/
│   │   ├── remediation/
│   │   ├── reports/
│   │   └── settings/
│   │
│   ├── components/
│   │   ├── ui/
│   │   ├── forms/
│   │   ├── charts/
│   │   └── data-tables/
│   │
│   ├── services/
│   │   ├── api/
│   │   ├── auth/
│   │   └── errors/
│   │
│   ├── stores/
│   ├── composables/
│   ├── types/
│   └── utils/
│
└── tests/
```

## **11.1 Main navigation**

**SecureScope**

Workspace

&#x20;Dashboard

&#x20;Compliance

&#x20;Assessments

&#x20;Evidence

&#x20;Assets

&#x20;Security Scans

&#x20;Findings

&#x20;Remediation

&#x20;Reports

&#x20;Team Members

&#x20;Settings

## **11.2 Required screens**

| Screen                | Purpose                            |
| --------------------- | ---------------------------------- |
| Login                 | Authentication                     |
| MFA                   | Second-factor verification         |
| Organization selector | Switch organizations               |
| Overview              | Compliance and security summary    |
| Framework catalog     | Browse framework versions          |
| Assessment details    | Manage requirement responses       |
| Evidence center       | Manage documents and reviews       |
| Asset inventory       | Manage authorized assets           |
| Scan details          | Review scan results                |
| Findings              | Manage technical findings          |
| Remediation           | Track fixes                        |
| Audit history         | View important activities          |
| Settings              | Organization and security settings |

### **Dashboard design principles**

Display different metrics for:

- Assessment progress.
- Applicable requirements.
- Unassessed requirements.
- Technical security findings.
- Critical and high-severity findings.
- Overdue remediation.
- Recent evidence activity.
- Scan execution status.

Do not merge these into one arbitrary compliance score.

# **12. REST API architecture**

Use versioned APIs.

Base path:

```
/api/v1/
```

### **12.1 Authentication**

```
POST   /auth/register
POST   /auth/login
POST   /auth/logout
POST   /auth/mfa/challenge
POST   /auth/mfa/verify
POST   /auth/mfa/enable
DELETE /auth/mfa/disable
GET    /auth/me
```

### **12.2 Organizations and tenancy**

```
GET    /organizations
POST   /organizations
GET    /organizations/{organization}
PATCH  /organizations/{organization}

GET    /organizations/{organization}/members
POST   /organizations/{organization}/invitations
DELETE /organizations/{organization}/members/{member}

GET    /workspaces
POST   /workspaces
GET    /projects
POST   /projects
```

### **12.3 Compliance**

```
GET    /frameworks
GET    /frameworks/{framework}/versions
GET    /requirements

GET    /assessments
POST   /assessments
GET    /assessments/{assessment}
PATCH  /assessments/{assessment}

GET    /assessments/{assessment}/responses
PUT    /assessments/{assessment}/responses/{requirement}

POST   /assessments/{assessment}/submit
POST   /assessments/{assessment}/review
POST   /assessments/{assessment}/close
```

### **12.4 Evidence**

```
GET    /evidence
POST   /evidence/uploads
POST   /evidence/uploads/{upload}/complete
GET    /evidence/{evidence}
POST   /evidence/{evidence}/review
GET    /evidence/{evidence}/download
```

### **12.5 Security assessment**

```
GET    /assets
POST   /assets
GET    /assets/{asset}
PATCH  /assets/{asset}

POST   /scan-authorizations
POST   /scans
GET    /scans
GET    /scans/{scan}

GET    /findings
GET    /findings/{finding}
PATCH  /findings/{finding}

POST   /findings/{finding}/remediation
POST   /remediation/{task}/verify
```

### **12.6 Reporting and audit**

```
GET    /reports/compliance
POST   /reports/compliance/export
GET    /reports/security
POST   /reports/security/export

GET    /audit-events
GET    /audit-events/{event}
```

### **API standards**

Every endpoint should follow:

- Consistent response envelopes.
- HTTP status conventions.
- Request validation.
- Pagination.
- Filtering.
- Sorting.
- Authorization policies.
- Rate limiting.
- Correlation IDs.
- Idempotency for important write operations.
- OpenAPI documentation.

For state-changing operations, record actor, organization, resource and decision history.

# **13. Infrastructure and deployment architecture**

Use Docker Compose for the first release. Design the deployment so components can later move to managed infrastructure without rewriting application logic.

## **13.1 Docker services**

| Container      | Responsibility              |
| -------------- | --------------------------- |
| nginx          | Reverse proxy               |
| backend        | Laravel API                 |
| frontend       | Vue production build        |
| queue-worker   | Background processing       |
| scheduler      | Scheduled tasks             |
| postgres       | Primary database            |
| redis          | Cache and queues            |
| scanner-worker | Isolated scan execution     |
| minio          | Local S3-compatible storage |
| prometheus     | Metrics                     |
| grafana        | Monitoring                  |
| loki           | Log aggregation             |

For local development, MinIO is useful. Production should use a properly secured S3-compatible storage service.

### **Docker Compose architecture**

```
services:
  nginx:
    image: nginx:stable
    depends_on:
      - backend
      - frontend

  backend:
    build:
      context: ./apps/backend
    depends_on:
      - postgres
      - redis

  frontend:
    build:
      context: ./apps/frontend

  queue-worker:
    build:
      context: ./apps/backend
    command: php artisan queue:work redis

  scheduler:
    build:
      context: ./apps/backend
    command: php artisan schedule:work

  postgres:
    image: postgres:16

  redis:
    image: redis:7-alpine

  scanner-worker:
    build:
      context: ./services/scanner
    profiles:
      - scanning

  minio:
    image: minio/minio
    profiles:
      - storage
```

This is an architectural illustration, not a complete production-ready Compose file. Add health checks, persistent volumes, non-root users, resource limits, network segmentation, secret handling and pinned image versions before deployment.

## **13.2 Network segmentation**

Separate the infrastructure into logical networks.

```
Internet
   |
   v
Public Network
   |
   +-- Nginx
          |
          v
Application Network
          |
          +-- Laravel
          +-- PostgreSQL
          +-- Redis
          +-- RabbitMQ (future)
          |
          v
Worker Network
          |
          +-- Queue Workers
          +-- Scanner Workers
          |
          v
Restricted Scan Egress
```

The scanner environment should not have unrestricted access to the application database, internal management interfaces or cloud metadata endpoints.

## **13.3 Production deployment evolution**

| Stage             | Infrastructure                             |
| ----------------- | ------------------------------------------ |
| Local development | Docker Compose                             |
| First alpha       | Single VPS + external backups              |
| Early SaaS        | Separate app and database hosts            |
| Growth            | Managed PostgreSQL and object storage      |
| Enterprise        | Isolated customer deployments              |
| Larger scale      | Orchestration and independent worker pools |

Do not introduce Kubernetes simply to make the architecture look enterprise-ready.

# **14. Observability and operational architecture**

Build observability into the application from the beginning.

## **14.1 Three pillars**

**Metrics**

Prometheus

**Logs**

Loki

**Traces**

OpenTelemetry

### **Important application metrics**

- API response time.
- API error rate.
- Queue backlog.
- Failed background jobs.
- Assessment completion time.
- Scan execution time.
- Scanner failure rate.
- Agent heartbeat status.
- Database connection usage.
- Evidence upload failures.
- Storage utilization.

### **Alerting**

Set up alerts for:

- Repeated authentication failures.
- Cross-tenant access violations.
- Scanner execution outside approved scope.
- Unusual administrative operations.
- Critical vulnerability findings.
- Queue processing failures.
- Database availability issues.
- Backup failures.
- Agent credential revocation events.

Never put secrets, access tokens or sensitive customer content in ordinary application logs.

# **15. Complete security architecture**

Because SecureScope itself is a security product, its own security posture is fundamental to its credibility.

## **15.1 Security layers**

| Layer            | Controls                                       |
| ---------------- | ---------------------------------------------- |
| Identity         | MFA, secure sessions, password protection      |
| Authorization    | RBAC, resource-level policies                  |
| Tenant isolation | Scoped queries, PostgreSQL RLS                 |
| API              | Rate limits, validation, CSRF protection       |
| Database         | Encryption, restricted roles, backups          |
| Storage          | Encryption, signed URLs, file validation       |
| Scanning         | Authorization, sandboxing, egress restrictions |
| Messaging        | Authenticated brokers, idempotency             |
| Audit            | Append-only records, integrity verification    |
| Infrastructure   | Firewall, TLS, patching                        |
| Operations       | Incident response, recovery testing            |

## **15.2 Threat modeling**

Create a threat model covering these scenarios:

| Threat                             | Main mitigation                                        |
| ---------------------------------- | ------------------------------------------------------ |
| Cross-tenant data exposure         | Tenant isolation tests and RLS                         |
| Malicious evidence upload          | Malware inspection and quarantine                      |
| Scanner abuse                      | Strict scope and isolated execution                    |
| Stolen agent credentials           | Revocation and credential rotation                     |
| Unauthorized administrative access | MFA and privileged access controls                     |
| Queue message tampering            | Authentication and payload validation                  |
| Audit log alteration               | Restricted writes and integrity checks                 |
| SSRF                               | Destination validation and network egress restrictions |
| Supply-chain compromise            | Dependency and container scanning                      |
| Backup compromise                  | Encryption and separate access controls                |

## **15.3 PCI DSS and SecureScope's own compliance**

There are two different things to distinguish:

1. SecureScope helps customers manage their PCI DSS obligations.
2. SecureScope may itself enter a customer's PCI DSS scope depending on its architecture, access and impact on the security of the cardholder data environment.

Do not design the platform to receive payment card data by default. It should manage security metadata, evidence and assessment workflows, not payment transactions.

The product itself is not automatically PCI DSS certified because it implements PCI-related controls.

Also, the framework should support both defined and customized assessment approaches, as well as compensating control documentation and targeted risk analysis. PCI SSC published additional guidance on these subjects in June 2026.&#x20;

[image](https://www.google.com/s2/favicons?domain=https://blog.pcisecuritystandards.org\&sz=32)

blog.pcisecuritystandards.org+1



Useful official resources:

- [PCI DSS official standard](https://www.pcisecuritystandards.org/standards/pci-dss/?utm_source=chatgpt.com)
- [PCI SSC Document Library](https://www.pcisecuritystandards.org/document_library/?utm_source=chatgpt.com)
- [Approved Scanning Vendors](https://www.pcisecuritystandards.org/assessors_and_solutions/approved_scanning_vendors/?utm_source=chatgpt.com)
- [PCI SSC ASV scanning FAQ](https://www.pcisecuritystandards.org/faqs/1234/?utm_source=chatgpt.com)

# **16. Testing architecture**

I would create separate test suites for business correctness, tenant isolation and scanner safety.

```
tests/
│
├── Unit/
│   ├── Compliance/
│   ├── Risk/
│   ├── Assessment/
│   └── Tenancy/
│
├── Feature/
│   ├── Authentication/
│   ├── Organizations/
│   ├── Evidence/
│   ├── Scanning/
│   └── Reporting/
│
├── Integration/
│   ├── Database/
│   ├── Storage/
│   ├── Queues/
│   └── ScannerAdapters/
│
├── Security/
│   ├── TenantIsolation/
│   ├── Authorization/
│   ├── SSRF/
│   ├── UploadSecurity/
│   └── AgentSecurity/
│
└── Performance/
    ├── API/
    └── Queue/
```

### **Minimum acceptance tests**

- Organization A cannot access Organization B's records.
- Organization switching cannot bypass membership checks.
- An expired or revoked agent cannot submit results.
- An unauthorized scan target is rejected.
- Scanner redirects cannot reach prohibited internal networks.
- Evidence approvals retain reviewer identity and history.
- Framework versions cannot silently change existing assessments.
- Failed queue jobs cannot create duplicate findings.
- Risk acceptance requires authorization and an expiry policy.
- Audit events cannot be silently overwritten through ordinary application APIs.

Use PHPUnit or Pest for Laravel, Go's standard testing framework for the agent, and Vitest for frontend components.

# **17. Complete repository structure**

This is the repository structure I would actually establish before development begins.

```
securescope/
│
├── apps/
│   ├── backend/
│   │   ├── app/
│   │   │   ├── Modules/
│   │   │   │   ├── Identity/
│   │   │   │   ├── Tenancy/
│   │   │   │   ├── Platform/
│   │   │   │   ├── Compliance/
│   │   │   │   ├── Framework/
│   │   │   │   ├── Assessment/
│   │   │   │   ├── Evidence/
│   │   │   │   ├── Assets/
│   │   │   │   ├── Scanning/
│   │   │   │   ├── Findings/
│   │   │   │   ├── Risk/
│   │   │   │   ├── Remediation/
│   │   │   │   ├── Audit/
│   │   │   │   ├── Reporting/
│   │   │   │   ├── Integration/
│   │   │   │   └── Billing/
│   │   │   ├── Shared/
│   │   │   └── Providers/
│   │   ├── database/
│   │   ├── routes/
│   │   ├── tests/
│   │   └── composer.json
│   │
│   └── frontend/
│       ├── src/
│       ├── public/
│       ├── tests/
│       └── package.json
│
├── services/
│   ├── scanner-agent/
│   ├── scan-worker/
│   └── report-worker/
│
├── packages/
│   ├── api-contracts/
│   ├── event-contracts/
│   └── scanner-contracts/
│
├── infrastructure/
│   ├── docker/
│   ├── nginx/
│   ├── postgres/
│   ├── redis/
│   ├── storage/
│   ├── monitoring/
│   └── deployment/
│
├── docs/
│   ├── architecture/
│   │   ├── SYSTEM_ARCHITECTURE.md
│   │   ├── BACKEND_ARCHITECTURE.md
│   │   ├── DATABASE_ARCHITECTURE.md
│   │   ├── TENANCY_ARCHITECTURE.md
│   │   ├── SECURITY_ARCHITECTURE.md
│   │   └── SCANNER_ARCHITECTURE.md
│   ├── api/
│   ├── database/
│   ├── security/
│   ├── compliance/
│   └── deployment/
│
├── scripts/
├── .github/
│   ├── workflows/
│   ├── ISSUE_TEMPLATE/
│   └── PULL_REQUEST_TEMPLATE.md
│
├── docker-compose.yml
├── Makefile
├── MISSION.md
├── WORKS.md
├── ARCHITECTURE.md
├── README.md
├── CONTRIBUTING.md
├── SECURITY.md
├── CODE_OF_CONDUCT.md
├── LICENSE
└── .gitignore
```

### **Open-source repository requirements**

- Apache 2.0 license.
- Clear contributor guidelines.
- Issue templates.
- Pull request template.
- Security vulnerability disclosure policy.
- Versioned releases.
- Automated tests.
- Reproducible development environment.
- Architecture decision records (ADRs).

One licensing consideration: Apache 2.0 is permissive, so others can use the code commercially and create proprietary derivatives while satisfying its license conditions. That's compatible with a managed SaaS business, but it doesn't guarantee that competitors must contribute their modifications back.

# **18. Architecture decisions — ADR register**

Record important technical decisions rather than allowing architecture to evolve randomly.

| ADR     | Decision                        | Status   |
| ------- | ------------------------------- | -------- |
| ADR-001 | Modular monolith                | Adopt    |
| ADR-002 | Laravel backend                 | Adopt    |
| ADR-003 | Vue 3 + TypeScript              | Adopt    |
| ADR-004 | PostgreSQL                      | Adopt    |
| ADR-005 | Shared-schema tenancy           | Adopt    |
| ADR-006 | Tenant isolation with RLS       | Adopt    |
| ADR-007 | Redis queue initially           | Adopt    |
| ADR-008 | Go scanner agent                | Planned  |
| ADR-009 | S3-compatible evidence storage  | Adopt    |
| ADR-010 | Versioned compliance frameworks | Adopt    |
| ADR-011 | Isolated scanner execution      | Adopt    |
| ADR-012 | Apache 2.0                      | Proposed |
| ADR-013 | Cloud control plane             | Later    |
| ADR-014 | RabbitMQ                        | Later    |
| ADR-015 | Kubernetes                      | Later    |

# **19. Final 30-day implementation plan**

The full architecture is the long-term blueprint. Your first month should implement only the first production-shaped slice of it.

Launch target: v0.1.0-alpha

| Days  | Engineering focus                      | Deliverable               |
| ----- | -------------------------------------- | ------------------------- |
| 1–3   | Repository, Docker, backend, frontend  | Running foundation        |
| 4–5   | Authentication, organizations, RBAC    | Identity and tenancy      |
| 6–7   | Database isolation, tests              | Secure tenant foundation  |
| 8–10  | Framework data model and catalog       | PCI framework engine      |
| 11–12 | Assessment workflows                   | Assessment management     |
| 13–14 | Evidence and dashboard                 | Compliance MVP            |
| 15–16 | Asset inventory and scope              | Asset management          |
| 17–18 | TLS and HTTP checks                    | Basic security scanner    |
| 19–20 | Trivy and result normalization         | Vulnerability integration |
| 21    | Findings and remediation               | Security management       |
| 22–23 | Audit trail and reports                | Governance workflows      |
| 24–25 | Tenant and scanner security tests      | Security hardening        |
| 26–27 | Documentation and API specs            | Open-source readiness     |
| 28    | Production-like Docker deployment      | Deployment package        |
| 29    | Demo and release preparation           | Launch materials          |
| 30    | GitHub release and public announcement | v0.1.0-alpha              |

## **19.1 What must work on launch day?**

**Community Edition acceptance criteria**

Release readiness checklist

## **0/15**

One-command Docker Compose setup with documented configuration

User registration and organization management

Secure multi-tenant authorization

PCI DSS 4.0.1 framework catalog using permitted content

Assessment creation and requirement responses

Evidence upload and review

Compliance progress and gap analysis

Authorized asset registration

Working TLS and HTTP security checks

Trivy integration

Findings and remediation workflows

Audit history

API documentation

Automated CI tests

Apache 2.0 license and contributor documentation

The Go agent, full continuous monitoring, billing, advanced enterprise SSO, RabbitMQ and Kubernetes are not release blockers for this first alpha.

# **20. Architecture priorities**

This is how I would prioritize engineering effort.

Priority 1

**Correctness and tenant isolation**

Secure data boundaries, reliable assessment history, framework versioning and audit integrity.

Priority 2

**Working compliance workflows**

Requirements, assessments, evidence and review processes.

Priority 3

**Useful security automation**

Authorized scans, normalized findings and remediation.

Priority 4

**Commercial SaaS operations**

Managed hosting, subscriptions, usage metering and enterprise integrations.

## **21. Recommended development milestones after launch**

| Version | Planned capabilities                             |
| ------- | ------------------------------------------------ |
| v0.1.0  | Compliance and basic security assessment         |
| v0.2.0  | Improved scanning and vulnerability intelligence |
| v0.3.0  | Go agent and continuous monitoring               |
| v0.4.0  | Advanced risk and evidence workflows             |
| v0.5.0  | ASV integrations and enterprise integrations     |
| v0.6.0  | Managed cloud tenant provisioning                |
| v1.0.0  | Production-grade SaaS release                    |

These are proposed milestones, not commitments to a fixed release schedule.

# **22. My final architectural recommendation**

For SecureScope, I would lock these decisions:

| Area            | Final direction                         |
| --------------- | --------------------------------------- |
| Product         | SecureScope                             |
| License         | Apache 2.0                              |
| Backend         | Laravel modular monolith                |
| Frontend        | Vue 3 + TypeScript                      |
| Database        | PostgreSQL                              |
| Queue           | Redis initially                         |
| Security agent  | Go                                      |
| Scanning        | Isolated workers and integrated tools   |
| Storage         | S3-compatible                           |
| Deployment      | Docker Compose initially                |
| Architecture    | Multi-tenant, event-driven where useful |
| First milestone | 30-day public alpha                     |
| Long-term       | Managed SaaS + self-hosted community    |

**The most important architectural principle:** SecureScope must be a compliance management platform first, a security assessment platform second, and a managed SaaS business third. All three should share one coherent domain model.

This gives you a meaningful open-source project to demonstrate your backend engineering and security architecture skills while leaving a realistic path to commercialization.

## **23. Immediate next step: establish the engineering specification**

I recommend creating these foundational documents before asking an AI coding agent to implement the system.

**Project documentation package**

| Document          | Purpose                                   |
| ----------------- | ----------------------------------------- |
| `MISSION.md`      | Product mission and boundaries            |
| `WORKS.md`        | AI agent's implementation rules and tasks |
| `ARCHITECTURE.md` | System architecture                       |
| `DATABASE.md`     | Database schema and relationships         |
| `SECURITY.md`     | Security principles and threat model      |
| `API.md`          | API conventions and contracts             |
| `ROADMAP.md`      | 30-day development milestones             |
| `CONTRIBUTING.md` | Open-source contribution guide            |
| `README.md`       | Public project documentation              |

Recommended next deliverable

**Create a complete AI-agent-ready engineering specification**, including module boundaries, database migrations, API contracts, security constraints, test requirements and implementation order.

I would use that specification as the single source of truth for development, so your AI coding agent builds a consistent system instead of independently inventing architecture for every module.