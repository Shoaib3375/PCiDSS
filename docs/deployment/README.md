# Deployment

SecureScope deploys with Docker Compose first and moves to managed infrastructure in stages, without rewriting application logic. The Community and Cloud editions run the same application with different deployment configuration ([TENANCY_ARCHITECTURE.md](../architecture/TENANCY_ARCHITECTURE.md#editions)).

**Status:** Only the development Docker Compose environment exists ([SYSTEM_ARCHITECTURE.md](../architecture/SYSTEM_ARCHITECTURE.md#development-topology)). Production images, a production Compose configuration and deployment automation are not built yet, and CI does not deploy.

## Deployment stages

| Stage | Infrastructure |
| --- | --- |
| Local development | Docker Compose |
| First alpha | Single VPS + external backups |
| Early SaaS | Separate app and database hosts |
| Growth | Managed PostgreSQL and object storage |
| Enterprise | Isolated customer deployments |
| Larger scale | Orchestration and independent worker pools |

## Production hardening still to do

The Compose example in `work.md` section 13.1 is an illustration, not a production file. Before any deployment, the stack needs the following; the development setup covers only parts of it.

- **Health checks** for every service. The backend already exposes `GET /api/v1/health` (database and Redis) and `/up`.
- **Persistent volumes** for stateful services. In development, PostgreSQL data sits on a volume mounted at `/var/lib/postgresql`.
- **Non-root users** in every container. In development, nginx already runs as a non-root user (`nginxinc/nginx-unprivileged`).
- **Resource limits** for every container, plus concurrency, bandwidth and timeout limits for scanner workers.
- **Network segmentation** into public, application and worker networks with restricted scan egress (`work.md` 13.2). Development has the `edge` and `data` networks.
- **Secret handling** that keeps secrets out of images, code and logs. Redis already requires a password.
- **Pinned image versions.** Development uses version tags such as `postgres:18-alpine` and `redis:8.6-alpine`, and Dependabot proposes updates.

Other production work from the plan:

- Production images, including the Vue production build for the `frontend` container.
- TLS, a WAF and rate limiting at the edge (`work.md` section 2); API rate limiting already runs in Laravel.
- A properly secured S3-compatible storage service ([ADR-009](../adr/0009-s3-compatible-evidence-storage.md)).
- Encrypted backups with separate access controls, and alerts on backup failures.
- Isolated scanner workers ([ADR-011](../adr/0011-isolated-scanner-execution.md)) and the Prometheus, Grafana and Loki stack.

## No Kubernetes until justified

Kubernetes is not introduced just to make the architecture look enterprise-ready ([ADR-015](../adr/0015-kubernetes.md)). Orchestration appears only at the "Larger scale" stage above; until then, the deployment targets are Docker Compose and managed services.
