# Billing module

- **Responsibility:** plans, subscriptions, usage metering and feature entitlements for the Cloud Edition.
- **Status:** later (post-launch). No code yet.
- **Planned data:** `platform` schema: `subscriptions`, `usage_records`.

## Rules

- Check features through entitlements (for example `security.scans`), not scattered plan conditions.
- An entitlement never replaces authorization. A higher plan must not grant access to another tenant's data.
