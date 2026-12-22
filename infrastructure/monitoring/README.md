# infrastructure/monitoring

Placeholder for Prometheus, Grafana, Loki and OpenTelemetry configuration.
Until then, every service logs to stdout/stderr (`docker compose logs`), and
backend log entries include the request's correlation ID.
