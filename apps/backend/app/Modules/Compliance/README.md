# Compliance module

- **Responsibility:** assessments and their requirement responses: applicability, response status, assessed approach, notes and links to evidence and remediation.
- **Status:** planned for days 11-12. No code yet.
- **Planned data:** `compliance` schema: `assessments`, `assessment_responses`.

## Rules

- The assessment lifecycle status is separate from individual requirement responses.
- Response options come from the framework configuration, not a hardcoded list.
- Keep the history of every decision, with the decision maker and timestamp.
- Report assessment completion and control implementation status as separate metrics. Never present them as a certification or a compliance percentage.
