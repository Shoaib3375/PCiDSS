# Evidence module

- **Responsibility:** evidence documents and their lifecycle: upload, validation, review, mapping to requirements, expiry and supersession.
- **Status:** planned for days 13-14. No code yet.
- **Planned data:** `evidence` schema: `evidence_items`, `evidence_versions`, `evidence_reviews`, `evidence_mappings`. File contents go to S3-compatible object storage, metadata to PostgreSQL.

## Rules

- Store objects under opaque keys in the organization's namespace (`organizations/{organization_uuid}/evidence/{evidence_uuid}`), never under client filenames.
- Before review: validate extension and actual content type, enforce size limits, scan for malware, and inspect for unexpected cardholder data.
- The SHA-256 hash checks integrity. It does not prove authenticity.
- Downloads use short-lived signed URLs, issued only after an authorization check.
- Uploaded files are never executed or rendered as trusted application content.
