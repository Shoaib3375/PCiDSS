# Compliance content

The compliance engine models frameworks, framework versions, requirements, testing procedures and evidence expectations ([ADR-010](../adr/0010-versioned-compliance-frameworks.md)). The first framework is PCI DSS 4.0.1. This page covers where framework content may come from, how to handle PCI SSC material, and which claims SecureScope must not make.

**Status:** The repository contains no framework content yet. The framework data model and catalog are planned for days 8-10 of the 30-day plan.

## Licensing caution

PCI DSS is published by the PCI Security Standards Council (PCI SSC), which holds its copyright. Do not copy PCI SSC standard text, such as requirement wording or testing procedures, into the public repository without checking the applicable licensing and permissions. This applies equally to code, seed data, fixtures, tests and documentation. When in doubt, leave the text out and raise the question in the pull request.

## Sources for PCI DSS 4.0.1 content

| Source | What it is | Where it lives |
| --- | --- | --- |
| Licensed content | Text used under a license or permission from PCI SSC | Only where the license allows it |
| Customer-provided data | Content a customer loads for its own organization | That customer's tenant data |
| Independently authored descriptions and mappings | Summaries, requirement mappings and evidence expectations written by contributors in their own words | The public repository |

- Independently authored content refers to requirements by identifier (for example `11.3.2`) and describes them in original words. It is never presented as the official text.
- Each framework version records its original source and publication metadata.
- The catalog tables in `work.md` 5.3 (`frameworks`, `framework_versions`, `requirements`) have no tenant column, so storing customer-provided content still needs a design that keeps it inside the customer's organization.

## Claims SecureScope must not make

- **ASV scans.** SecureScope's own scanners provide technical assessment and vulnerability management. Running Nmap, ZAP or any other scanner does not satisfy PCI DSS Requirement 11.3.2, which calls for external vulnerability scans by a PCI SSC Approved Scanning Vendor (ASV). SecureScope instead plans ASV report ingestion, verification metadata, scheduling and remediation tracking.
- **Certification.** Assessment completion and control implementation status are separate metrics. Neither is presented as a PCI DSS certification or a formal compliance percentage without clear qualification.
- **SecureScope's own status.** Implementing PCI-related controls does not make the product PCI DSS certified. SecureScope may itself fall into a customer's PCI DSS scope, depending on its architecture, access and impact on the cardholder data environment, and it is not designed to receive payment card data.
- **Scanner results as decisions.** A scanner observation, such as "MFA appears enabled", is not a compliance decision. Only an authorized assessment workflow decides whether a requirement is met.

## Assessment approaches

The framework model must support the defined and customized approaches, compensating control documentation and targeted risk analysis. PCI SSC published new guidance on compensating controls and the customized approach in June 2026 (linked below).

## Official resources

- [PCI DSS standard](https://www.pcisecuritystandards.org/standards/pci-dss/)
- [PCI SSC Document Library](https://www.pcisecuritystandards.org/document_library/)
- [Approved Scanning Vendors](https://www.pcisecuritystandards.org/assessors_and_solutions/approved_scanning_vendors/)
- [PCI SSC FAQ 1234: ASV scans and PCI DSS compliance](https://www.pcisecuritystandards.org/faqs/1234/)
- [Guidance on compensating controls and the customized approach (PCI SSC blog, June 2026)](https://blog.pcisecuritystandards.org/pci-ssc-publishes-new-guidance-on-compensating-controls-and-the-customized-approach)
- [PCI DSS v4.x targeted risk analysis guidance (PCI SSC blog)](https://blog.pcisecuritystandards.org/just-published-pci-dss-v4-x-targeted-risk-analysis-guidance)
