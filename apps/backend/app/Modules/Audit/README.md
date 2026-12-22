# Audit module

- **Responsibility:** security and business audit events: who did what, to which resource, when, with which correlation ID.
- **Status:** planned for days 22-23. No code yet.
- **Planned data:** `platform` schema: `audit_events`.

## Rules

- Audit events are append-only from the application's perspective. No API updates or deletes them.
- Use restricted database permissions for audit writes, and add tamper evidence (hash chaining or signed checkpoints).
- Never put passwords, tokens, cardholder data or file contents in audit metadata.
