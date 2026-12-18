# Project Rules & AI Guidelines — CakraHR

## 1. Tech Stack & Architecture
- **Backend:** PHP ^8.2 / Laravel 12
- **Frontend:** Blade + Tailwind CSS 4 + Vite 7
- **Database:** MySQL (local XAMPP, database `cakra_hris`)
- **Testing:** PHPUnit 11 via `php artisan test`
- **Architecture:** MVC with supporting Services. Keep business logic reusable in
  `app/Services`, HTTP handling in `app/Http/Controllers`, and views in
  `resources/views`. Do not put heavy business logic in controllers or views.

### Project-specific constraints
- Employee self-service attendance must use `/m/absen` (GPS + selfie + KPI).
- Legacy web clock-in/out endpoints must not bypass the mobile attendance rules.
- Manual admin/HR attendance input is a separate, intentional flow.
- KPI synchronization targets BD Workspace and must remain idempotent by
  employee NIK + period.

## 2. Security & Data Boundaries
- **NEVER** read, print, copy, or send the contents of `.env`, API keys,
  passwords, tokens, certificates, or real employee/production data to an AI.
- Use `.aiignore` / `.cursorignore`, dummy data, and sanitized excerpts when
  debugging logs or queries.
- Do not expose local credentials in commits, pull requests, issues, or chat.

## 3. Coding Standards
- Keep code clean, modular, and readable.
- Use descriptive English names for variables, functions, classes, and routes.
- Validate every input on forms and API endpoints.
- Use Eloquent ORM or query-builder parameter binding for database access.
  Raw SQL without parameterization is prohibited.
- Prefer Laravel/framework features before adding a new package.

## 4. Strict Boundaries (AI Must Not Do Without Explicit Instruction)
- **DO NOT** modify `.env`, Docker configuration, web-server configuration,
  or deployment settings without explicit instruction.
- **DO NOT** create or run destructive migrations or commands
  (`DROP TABLE`, `DROP COLUMN`, `TRUNCATE`, mass deletion) without a written
  warning at the start of the response and explicit approval.
- **DO NOT** add an external package if the feature can be implemented with
  built-in Laravel/PHP functionality.
- **DO NOT** delete existing comments, functions, routes, or behavior unless
  specifically requested.
- **DO NOT** rewrite a whole file when only a small section must change.

## 5. Workflow & Verification
- Work incrementally: one feature, endpoint, component, or bug fix at a time.
- Before claiming completion, run the relevant local tests
  (`php artisan test`, or the narrowest relevant test filter) and report the result.
- Treat AI-generated code as junior-developer output: review queries,
  authorization/role checks, validation, and newly suggested packages for
  hallucinated or malicious dependencies before use.
- Do not commit directly to `main` or production. Use a `feature/...` branch
  and a pull request when Git is initialized.
- Review `git diff` before committing.

## 6. Output Format & Mandatory Change Log
- Change only the relevant section of a file.
- After every code modification, end the response with this exact summary:

### Ringkasan Perubahan
- **File Terdampak:** `[file_1]`, `[file_2]`
- **Apa yang Diubah:** [point-by-point summary]
- **Alasan Teknis:** [why the change is necessary]
- **Dampak / Perhatian Khusus:** [side effects, migrations, env vars, or follow-up checks]
- **Saran Commit Message:** `[type]: [short description]`

Use Conventional Commits types such as `feat:`, `fix:`, `refactor:`, `docs:`,
`test:`, or `chore:`.
