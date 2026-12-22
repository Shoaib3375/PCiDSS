# Scanning module

- **Responsibility:** scan authorization, orchestration and execution through isolated scanner workers, and normalization of scanner output.
- **Status:** planned for days 17-20 (TLS and HTTP checks, then Trivy). No code yet.
- **Planned data:** `security` schema: `scan_jobs`, `scan_results`.

## Rules

- Never invoke scanning tools from HTTP controllers. Controllers create scan jobs; isolated workers run them.
- Scan only authorized assets. Block private, loopback, link-local and cloud metadata addresses unless an authorized private-network connector is used.
- Revalidate DNS and resolved IPs when the job runs, and do not follow redirects into prohibited networks.
- Apply concurrency, bandwidth and timeout limits, and keep a complete authorization and execution log.
- There is no endpoint for arbitrary command execution.
- SecureScope is not an Approved Scanning Vendor (ASV). External ASV scans are ingested and tracked, not replaced.
