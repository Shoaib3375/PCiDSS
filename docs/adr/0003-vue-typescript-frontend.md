# ADR-003: Vue 3 and TypeScript frontend

- **Status:** Accepted
- **Date:** 2026-12-22

## Context

SecureScope needs a browser dashboard for assessments, evidence, assets, scans, findings, remediation, reports and settings. It talks to the backend only through the REST API and should catch type errors at build time.

## Decision

The frontend in `apps/frontend` is a single-page application built with Vue 3.5, TypeScript 6 and Vite 8, with Pinia for state, Vue Router and Tailwind CSS 4. Node.js 26 LTS (`node:26-alpine`) runs the tooling, and Vitest runs component tests. The source is organized by product domain (`src/modules/<domain>`), as laid out in `work.md` section 11.

## Consequences

- nginx serves the SPA and the API from the same origin, so CORS stays closed (`CORS_ALLOWED_ORIGINS` is empty).
- In development, nginx proxies the Vite dev server, including its HMR websocket. A production build image does not exist yet.
- CI runs lint, the format check, unit tests and the production build.
- The domain layout from `work.md` section 11 is filled in as features are added.

## Alternatives considered

None are recorded in the architecture plan.
