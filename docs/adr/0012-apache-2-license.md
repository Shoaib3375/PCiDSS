# ADR-012: Apache License 2.0

- **Status:** Proposed
- **Date:** 2026-12-22

## Context

SecureScope is developed as open source and is planned as a managed SaaS business. The Community and Cloud editions are built from one shared core, so the license of that core applies to both.

## Decision

The shared SecureScope core is licensed under the Apache License 2.0.

## Consequences

- Apache 2.0 is permissive. Others can use the code commercially and create proprietary derivatives, provided they meet the license conditions.
- This is compatible with a managed SaaS business run by the project, but it does not require competitors to contribute their modifications back.
- The repository already uses the Apache License 2.0 ([LICENSE](../../LICENSE)), and `work.md` names it as the project license. Its ADR register still lists the decision as Proposed, so this record stays Proposed until the maintainers accept it.

## Alternatives considered

`work.md` does not compare other licenses. Anyone who wants competitors to share their modifications would need to evaluate a different license before this record is accepted.
