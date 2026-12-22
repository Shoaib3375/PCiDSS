# API contracts

[openapi.yaml](openapi.yaml) is the OpenAPI 3.1 contract for the SecureScope
REST API under `/api/v1`. Update it in the same pull request as any endpoint
change. API conventions are described in [docs/api/README.md](../../docs/api/README.md).

Lint the contract with any OpenAPI 3.1 linter, for example:

```sh
npx @redocly/cli lint packages/api-contracts/openapi.yaml
```
