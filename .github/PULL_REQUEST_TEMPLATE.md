## Summary

<!-- What does this change do, and why? Link the issue it addresses. -->

## Type of change

- [ ] Bug fix
- [ ] Feature
- [ ] Refactoring or maintenance
- [ ] Documentation
- [ ] Infrastructure or CI

## Checklist

- [ ] Tests added or updated in the right suite (Unit, Feature, Integration, Security)
- [ ] Pint, frontend lint, format and type checks, and `go vet` pass locally
- [ ] Tenant-owned data is scoped to the server-resolved organization and covered by a cross-tenant test (if applicable)
- [ ] No secrets, tokens, cardholder data, customer content or PCI SSC standard text in code, fixtures or logs
- [ ] API changes are reflected in `packages/api-contracts/openapi.yaml`
- [ ] Architecture decisions are recorded in `docs/adr` (if applicable)
- [ ] Module README and `docs/` updated where behavior changed

## Security notes

<!-- Threat-model impact: new permissions, data flows, external calls or scan targets. Write "None" if there are none. -->
