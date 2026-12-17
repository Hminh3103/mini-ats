# Mini ATS project guidance

Mini ATS is a server-rendered PHP 8.1+ and HTML application organized as MVC + Services. It uses PDO with `pdo_mysql` and targets MySQL 8 or MariaDB 10.4+. See `README.md` for local setup and database initialization.

## Project architecture

- `public/index.php` is the HTTP entry point. Use `public/` as the document root and declare routes in `router/web.php`.
- `app/Controller/` reads `Core\Request`, applies HTTP checks such as CSRF, calls services, and renders views or redirects.
- `app/Service/` validates and normalizes input, applies business rules, and coordinates models. Keep services independent of HTTP, sessions, and HTML.
- `app/Model/` reads and writes data through `Core\Database` and PDO. Use prepared statements for queries with input parameters.
- `app/View/` holds PHP templates and shared layouts. Use `Core\View::render()` from controllers and `e()` for dynamic text and HTML attribute values. Put public assets in `public/assets/`.
- `core/` holds shared infrastructure. Keep PSR-4 namespace and filename casing consistent with `composer.json` (`App\` maps to `app/` and `Core\` to `core/`). `core/bootstrap.php` supports autoloading without Composer.

## Follow the existing structure

- Before editing, trace the affected route through its controller, service, model, and view. Use the existing jobs feature as a reference for routing, validation errors, and redirects.
- Reuse existing conventions and preserve route paths, status codes, and form fields unless the task calls for changes. Keep browser form validation backed by server-side checks, and preserve CSRF validation for requests that change data.
- Add schema changes as the next numbered SQL migration in `database/migrations/`. Preserve existing data and verify migrations against a disposable database before applying them to an existing database.
- Follow the environment-based configuration in `config/`. Document new settings in `.env.example` using example values. Keep secrets in the environment or local `.env` and uploads under `storage/uploads/` outside the document root.

## Comment language

- Write code comments in Vietnamese. Explain reasons, business rules, or unclear context; do not add comments to self-explanatory code.
- Maintain variable, function, class names, and technical documentation according to the project's existing conventions; the only mandatory language requirement is that code comments must be written in Vietnamese.

## Tests

- Put local business-rule tests in `tests/`. If present, follow `tests/job-validation.php` for validation checks that run without a database.
- Add a focused test or repeatable check for new business rules and relevant failure cases. Use a disposable database for checks that write data.

## Git ignore rules

- The root `.gitignore` excludes the local `.env`, Composer's `vendor/`, the local `tests/` directory, editor and OS files, and uploaded files.
- Keep `.env.example` and `storage/uploads/.gitkeep` available for version control.

## Verify before finishing

- Run `php -l <file>` for each changed PHP file. For changes to job validation, run the local `php tests/job-validation.php` check if present, or use a repeatable equivalent.
- For HTTP or view changes, run `php -S localhost:8000 -t public` and verify the affected route, including its error paths.
- Review the affected callers, layer boundaries, and data impact. Report which checks passed and any specific environment limitations.

## Handoff

When a handoff is requested, use `HANDOFF.md` at the project root. Record the objective, completed work, changed files, verification results, blockers, and next steps. Read the file when resuming handed-off work and keep secrets out of it.
