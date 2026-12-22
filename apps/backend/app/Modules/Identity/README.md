# Identity module

- **Responsibility:** users, login, MFA (TOTP and WebAuthn), sessions and API tokens.
- **Status:** planned for days 4-5. No code yet.
- **Planned data:** `identity` schema: `users`, `sessions`, `mfa_methods`, `personal_access_tokens`.

## Rules

- Laravel Sanctum (SPA sessions and API tokens) is installed as part of this module.
- Replace Laravel's default `users` table with UUIDv7 keys before other modules reference users.
- Never log passwords, tokens, recovery codes or MFA secrets.
