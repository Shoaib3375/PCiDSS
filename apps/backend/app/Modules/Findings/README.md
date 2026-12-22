# Findings module

- **Responsibility:** technical security observations from scans, agents and integrations, with severity and status.
- **Status:** planned for day 21. No code yet.
- **Planned data:** `security` schema: `findings`, `vulnerability_references`.

## Rules

- A finding is a technical observation. It never changes a compliance decision on its own.
- Processing scan results is idempotent: retried or failed jobs must not create duplicate findings.
