# Integration module

- **Responsibility:** connections to external providers and APIs, such as vulnerability data sources and ASV report ingestion.
- **Status:** later (post-launch). No code yet.
- **Planned data:** `platform` schema: `integrations`.

## Rules

- Integration credentials live in a secret store, never in code, the database in plain text, or logs.
- Validate and size-limit every payload received from an external system.
