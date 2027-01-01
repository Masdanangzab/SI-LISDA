# Production readiness — RC22

Baseline SHA-256: e596a8d256b35f3393becb86fb98717d6ec990c11892ec784f5e5d89734eed9d.

Local verification: PHP 8.4.24; 118 PHP files linted with zero failures; 15 standalone regression scripts exit 0. Laravel, MySQL and MariaDB staging suites each exit 1 because Docker is unavailable. No production readiness claim.

Release gates: import full RC22 source, run three CI suites, review Composer lock and audit, verify RBAC and NIK privacy, KTA signed URLs, Excel/PDF, backup/restore, official region and IPM references, authorized external integrations, UAT and deployment approval. Use synthetic data only. No automatic deployment.
