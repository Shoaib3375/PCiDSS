# ADR-010: Versioned compliance frameworks

- **Status:** Accepted
- **Date:** 2026-12-22

## Context

PCI DSS changes over time, and SecureScope may support other frameworks later. An assessment must keep the meaning it had when it was made, even after a new framework version is published. The first release implements PCI DSS 4.0.1.

## Decision

SecureScope has a generic framework engine rather than a PCI DSS-only model:

```text
Framework
  └── Framework Version   (original source and publication metadata preserved)
        ├── Requirements  (statements, testing procedures, applicability notes, customized objectives)
        ├── Assessment methodologies
        └── Evidence expectations
```

Published framework versions are immutable, and each assessment references one framework version. Response options are configured per framework instead of one hardcoded list of statuses.

## Consequences

- A new framework version never silently changes an existing assessment; this is one of the minimum acceptance tests.
- Assessment responses keep their full history, including reviewer decisions.
- Framework content must respect PCI SSC licensing ([docs/compliance](../compliance/README.md)).
- The framework data model and catalog are planned for days 8-10.

## Alternatives considered

- **A data model that only understands PCI DSS:** rejected by `work.md` section 6.1.
