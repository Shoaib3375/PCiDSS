# Framework module

- **Responsibility:** the compliance framework catalog: frameworks, versions, requirements, testing procedures and evidence expectations. PCI DSS 4.0.1 is the first framework.
- **Status:** planned for days 8-10. No code yet.
- **Planned data:** `compliance` schema: `frameworks`, `framework_versions`, `requirements`, `testing_procedures`.

## Rules

- A published framework version is immutable. Changes create a new version, and existing assessments keep the version they started with.
- Preserve the source and publication metadata of every version.
- Do not commit copyrighted PCI SSC standard text. Use licensed content, customer-provided data or independently written descriptions.
