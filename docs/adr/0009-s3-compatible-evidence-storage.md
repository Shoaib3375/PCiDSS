# ADR-009: S3-compatible evidence storage

- **Status:** Accepted
- **Date:** 2026-12-22

## Context

Evidence documents, reports and scan results are sensitive and can be large. PostgreSQL should hold their metadata, not their contents. Storage must support encryption, per-organization namespaces, opaque keys and short-lived signed download URLs.

## Decision

Files are stored in S3-compatible object storage, under `organizations/{organization_uuid}/` for evidence, reports, scan results and attachments, with separate `quarantine/`, `temporary/` and `system-reports/` areas. Object keys are opaque, never customer-provided filenames. PostgreSQL stores each file's metadata and SHA-256 hash. Production uses a properly secured S3-compatible service.

## Open point: local development store

`work.md` proposes MinIO for local development. The MinIO community edition stopped publishing images in October 2025, and its repository was archived upstream in 2026, so MinIO is not used. The local store will be chosen at the evidence milestone (days 13-14 of the 30-day plan). Candidates to evaluate then, with no commitment now: Garage, SeaweedFS, RustFS, or a cloud provider's service.

## Consequences

- Docker Compose has no object storage service until that choice is made.
- Application code should depend only on the S3-compatible API, so the local and production stores can differ.
- Uploads pass validation, malware scanning and sensitive-data inspection before review ([SECURITY_ARCHITECTURE.md](../architecture/SECURITY_ARCHITECTURE.md#evidence-storage)).

## Alternatives considered

- **File contents in PostgreSQL:** rejected; `work.md` 5.3 keeps file metadata in PostgreSQL and contents out of it.
- **MinIO for local development:** no longer viable (see the open point).
