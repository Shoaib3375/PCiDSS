# Assessment module

- **Responsibility:** assessment workflows and reviews, from draft through review to closure, including "needs changes" and reassessment.
- **Status:** planned for days 11-12. No code yet.
- **Planned data:** `compliance` schema: `assessment_reviews`.

## Rules

- Only an authorized review workflow decides whether a requirement is satisfied. Scanner observations are inputs, not decisions.
- Record every submission, review and change request with the actor and timestamp.
- Emit domain events (for example `AssessmentSubmitted`) for notifications and audit instead of calling other modules directly.
