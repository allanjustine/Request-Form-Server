# AGENTS.md — Reference Laravel backend

## Repository role

This repository is the active Laravel backend maintenance target for the original Request-Form System.

- Read `D:\Request-Form\PROJECT_HANDOFF.md` and `D:\Request-Form\learning\PROGRESS.md` before starting a task.
- Treat `D:\Request-Form\rebuild\request-form-server-v2` as a completed, read-only comparison baseline. Port the intent of a proven fix only after checking that it fits this repository's older architecture and contracts.
- This repository currently targets PHP `^8.2`, Laravel `^11.9`, and Sanctum `^4.0`. Do not apply Laravel 13 code or configuration mechanically.
- Preserve the untracked root `env` file. It may contain local credentials: do not read, edit, print, stage, or commit it.

## Working agreement

- Default to Mentor Mode: explain one manageable task, its reason, exact files, and a focused verification step. The learner normally writes the application code.
- Edit application code only when the user explicitly asks for implementation or a fix. A request to inspect, explain, plan, or review is read-only.
- Before editing, inspect the relevant controller, request, model, policy or middleware, route, service, resource, migration, and tests. Verify behavior in source rather than relying only on the handoff.
- Make the smallest compatible change. Do not bulk-copy the rebuild, redesign unrelated code, or silently change API shapes, request workflows, calculations, roles, permissions, or status transitions.
- Preserve unrelated working-tree changes. Do not commit, push, merge, rebase, reset, or switch branches unless the user explicitly requests it.

## Authentication and authorization

- Treat the browser and every request parameter as untrusted. Laravel remains the security and authorization boundary.
- Keep protected endpoints behind `auth:sanctum` unless a route is intentionally public. Registration, login, password recovery, reference lists, feedback, and other public routes must remain explicit and narrowly scoped.
- Authenticate the acting user from the request. Never trust client-supplied user IDs, roles, branch codes, ownership fields, totals, or approval state.
- Enforce ownership and role or assignment checks on every record lookup and mutation. Prevent IDOR by scoping queries to records the authenticated user may access or by using an explicit policy or gate.
- Do not infer that an endpoint is Admin-only merely from a controller folder or frontend page. Preserve intentional any-authenticated-role access unless a change is approved and covered by tests.
- UI hiding is not authorization. Sensitive operations must be rejected by Laravel even when called directly.

## Validation and data safety

- Prefer dedicated Form Requests for non-trivial inputs. Use validated and allowlisted data; do not pass `$request->all()` into models or services.
- Keep mass-assignment rules explicit. Server-owned IDs, codes, totals, statuses, requester identity, approval metadata, and timestamps must not be client writable.
- Use route-model binding or checked queries consistently. Return the existing safe not-found or forbidden response without leaking another user's record.
- Keep multi-record request, approval, share, notification, and file operations transactional when partial writes would corrupt workflow state.
- Preserve database compatibility. Do not run or create migrations, seeders, destructive SQL, or production data operations unless the user explicitly authorizes that task.
- Do not expose raw models, password fields, tokens, internal storage paths, signatures, private attachments, or unnecessary employee data. Prefer Resources or explicit response DTOs.

## Files, mail, queues, and external services

- Validate upload type, size, and ownership. Store private attachments and signatures privately and authorize every download or stream.
- Never accept arbitrary filesystem paths, URLs, mail recipients, queue names, or redirect targets from the browser.
- Keep SMTP, database, storage, and API credentials in environment configuration. Never log or commit secrets.
- Preserve existing queue and notification behavior unless the task explicitly changes it. Tests must not send real mail or contact external services.

## Dependencies and verification

- Do not install or upgrade Composer packages, PHP, Laravel, or infrastructure dependencies without explicit approval.
- Add or update focused PHPUnit tests for behavior changes, especially authentication, authorization, validation, workflow state, and regression cases.
- Run the narrowest relevant test first, then broader tests in proportion to risk. Use only the local/test database configuration; never run tests or migrations against staging or production.
- Report the exact commands and outcomes. If a check cannot run, state why instead of claiming it passed.

