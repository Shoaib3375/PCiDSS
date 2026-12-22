# Scan worker

Placeholder. The isolated worker that executes authorized scan jobs (TLS and
HTTP checks in days 17-18, Trivy in days 19-20) will live here. It will run as
an unprivileged user in its own container, on a network without access to the
application database, internal management interfaces or cloud metadata
endpoints, and with restricted egress.

Its Compose service will be added with the first scanner. See
[SCANNER_ARCHITECTURE.md](../../docs/architecture/SCANNER_ARCHITECTURE.md).
