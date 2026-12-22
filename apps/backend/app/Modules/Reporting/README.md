# Reporting module

- **Responsibility:** compliance and technical security reports and their exports.
- **Status:** planned for days 22-23. No code yet.

## Rules

- Show assessment completion, control implementation status and technical findings as separate metrics. Do not merge them into one compliance score.
- Reports are generated asynchronously and stored in the organization's storage namespace.
- Every export is authorized and recorded as an audit event.
