# Assets module

- **Responsibility:** the asset inventory: asset types, identifiers, ownership and assessment scope.
- **Status:** planned for days 15-16. No code yet.
- **Planned data:** `security` schema: `assets`, `asset_scopes`.

## Rules

- An asset can be scanned only after its ownership and the customer's authorization are verified.
- Asset identifiers are unique per organization, not globally.
