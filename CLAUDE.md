<laravel-boost-guidelines>
=== .ai/project rules ===

# Project Workflow

## Definition of Done

- A task is finished only when `composer check` passes. It runs Pint, PHPStan, Oxfmt + Oxlint, tsc, Vitest and Pest, and stops at the first failure. Pest runs in parallel in `composer check`, one process per core. `composer check:browser` runs the browser tests one at a time: each keeps a browser and the app busy, so on CI's two cores parallel browser tests were slower.
- Run `composer fix` to apply the fixes Pint, Oxfmt and Oxlint can make on their own, then run `composer check` again.
- After changing a page, a form or anything a user clicks through, also run `composer check:browser`. It builds the frontend, with no SSR bundle, and runs the browser tests in `tests/Browser`.
- While working, run the narrowest tests that cover the change (`php artisan test --compact --filter=...`, `npm run test -- <file>`). `composer check` is the final gate.
- UI means the pages, layouts and components under `resources/js`, and `resources/css`. The project decides what its pages show and how they are laid out.
- These UI rules override every skill, `shadcn` and `tailwindcss-development` included: ignore any skill advice to edit `resources/js/components/ui/`, to change or add CSS variables, or to apply or switch a preset that a skill gives on its own initiative (applying a preset the user asked for is fine).
- Invoke the `page-design` skill before creating a page, changing how one is laid out, or adding anything to one that its visitors see. Finish its look-and-fix rounds before you report the task as done.
    - While brainstorming, write its brief into the design document, and later into the plan. Show the three directions of a new or redesigned showcase page then too, as throwaway mockups, and let the user pick one. Whoever builds the page gets the brief and the chosen direction.
    - Opus does this work. A session on another model gives the page to a subagent on Opus and does the rest of the task itself.
    - It is the only skill for page design: do not use `frontend-design`, `impeccable` or another one.
    - Look at a page only through `composer screenshots` (see the skill). Never open a visible browser window to look at a page yourself: no Chrome tool, no `open`, no Playwright command line, no headed or debug mode. `.claude/settings.json` denies the ones it can, and `tests/Unit/ProjectRulesTest.php` fails on headed or debug mode and on a missing `permissions.deny` entry. Showing the owner mockups while brainstorming is not looking at a page.
- Before writing or changing UI, invoke the `shadcn` skill (in Claude Code, with the Skill tool). Reading its files is not enough: invoking it also loads the project's shadcn configuration and the components it has. Where it disagrees with `tailwindcss-development` or `inertia-react-development` on components or styling, follow the `shadcn` skill.
- Colours and style come only from the shadcn preset the project applied, or the starter kit's theme before one is applied. Never change what the preset sets: a colour token in `:root` or `.dark` (chart and sidebar colours included), the radius, the fonts it chose or a component's classes. Not for contrast either.
- The only additions to `resources/css/app.css` beyond the preset are the template's four hand fixes. Take them from the template's `app.css`; `tests/Unit/ProjectRulesTest.php` checks for: the CJK fallback `'PingFang SC', 'Hiragino Sans GB', 'Microsoft YaHei', 'Noto Sans SC'` right after the first family of `--font-sans`, `font-variant-numeric: tabular-nums;` on `body`, `cursor: pointer` on buttons that are not disabled, and a single `@theme` block. After a preset re-apply, put them back. The test reports any that are missing.
- When a preset is applied, `vite.config.ts` loads the fonts the preset chose, in place of the starter kit's Instrument Sans.
- Components come from shadcn's CLI. Never edit a file in `resources/js/components/ui/`, not even for a functional or accessibility fix. When a component cannot do what a page needs, use another shadcn component.
- Invoke the `web-design-guidelines` skill on the changed UI files before you report a task that changed UI as done, and in every review of a diff that changes UI. An implementer fixes what it finds or says why a finding stays. A reviewer reports what it finds as findings. A finding whose fix would change the preset, add anything to `resources/css/app.css` beyond the four hand fixes, or edit a shadcn component file (see the components rule) is not fixed, and a reviewer does not report it. Judge by the skill's own rules only: never apply an outside standard, such as a WCAG contrast ratio, as if the skill said it.
- Add shadcn components with its CLI. The `packageManager` field in `package.json` keeps the CLI on npm: without it, the starter kit's `pnpm-workspace.yaml` makes it install with pnpm. Preview first with `DO_NOT_TRACK=1 npx shadcn@latest add <name> --dry-run`. `--dry-run` lists every package the components use, installed or not: when it lists one that `package.json` does not have, ask the owner to approve it before you run the add. To keep every component the project already has, answer no to each overwrite prompt: `yes n | DO_NOT_TRACK=1 npx shadcn@latest add <name> --yes`. An unanswered prompt ends the run with nothing written. Overwrite an existing component only after reading its `--diff`.
- When you fix problems from a quality-check report (`docs/quality-checks/`) and decide one is not a problem, add it to `docs/quality-checks/dismissed.md` as the report says, so the next check skips it.
- A hook (`.ai/hooks/check.sh`, wired up in `.claude/settings.json`) runs `composer check` when a turn ends. When it reports failures, fix them before finishing.
    - After each edit it notes the worktree the edited file is in. When a turn ends it checks those worktrees and the one the session's cwd is in, but only a worktree whose uncommitted changes differ from the last ones that passed there, whoever made them.
    - When all of a worktree's uncommitted changes are Markdown, it formats them with the worktree's own `node_modules/.bin/vp` and runs `vp check` on them instead of `composer check`.
    - A second failure in a row, or another test run holding the test database, only prints a message and lets the turn end. Neither counts as a pass: run `composer check` yourself.

## Project Rules

- Every rule and check comes from the template. A project adds no rule or check of its own, of any kind: no guideline file or section, no `.ai/rules`, no skill, no lint or static-analysis rule, and no test that checks how code is written rather than what the project's features do. A problem that needs a rule or a check is raised with the template owner, fixed in the template and synced down.
- Tests of the project's own features are not rules, and neither are the values the template asks a project to fill in, such as the page sweep's lists in `tests/Support/*.php`. Nor are the skills and guidelines Boost installs for a Composer package the project uses.
- There is no place for business context either. What the app is for and its domain terms live in the project's specs (`docs/superpowers/specs/`) and its code. Do not write them into a guideline.
- A project's own `arch()` tests are rules too, safety ones included, such as a tenant-isolation test. The template's `tests/Unit/ArchTest.php` is the only architecture test.
- `tests/Unit/ProjectRulesTest.php` fails `composer check` on the parts of these rules a test can see.

## Development Workflow (superpowers)

- Work through the superpowers skills: brainstorming, then writing-plans, then subagent-driven-development (or executing-plans), then requesting-code-review and finishing-a-development-branch. Use systematic-debugging for bugs and verification-before-completion before saying anything is done.
- Write design specs to `docs/superpowers/specs/` and implementation plans to `docs/superpowers/plans/`. They are part of this workflow, so writing them needs no separate request; this overrides the general rule about creating documentation files.
- laravel-superpowers itself deletes its own specs and plans from `docs/superpowers/` before the branch that wrote them merges into `develop`. Git history keeps them, and projects started from the template do not receive them. This applies only to laravel-superpowers: a project keeps its own.
- Changes to behaviour or logic are test-driven: write the failing test first. Pure copy, styling and layout changes need no new tests, but `composer check` must still pass.

## Branches

- `main` is what has been released. `develop` is where finished work comes together. Work happens on short-lived branches cut from `develop` (`feature/<name>`, `fix/<name>`) and merges back into `develop` when `composer check` and `composer check:browser` pass. `develop` goes into `main` only as a release, when the user asks for it. Reviews and diffs compare against `develop`, not `main`.
- Never run `composer` or `php artisan boost:update` with `-q`, and after any `composer update`, `require` or `remove` check that `git status` shows no template file rewritten.

### Template-owned and mixed files

- The template owns these paths. A project does not edit them, and a template sync takes them whole from the template:
    - `tests/Support/Template/`
    - `tests/Browser/PageSweepTest.php`
    - `tests/Browser/BrowserActionTimeoutTest.php`
    - `tests/Browser/PageScreenshotsTest.php`
    - `tests/Feature/SweptPagesTest.php`
    - `tests/Feature/TestDatabaseTest.php`
    - `tests/Feature/TestTimeLimitTest.php`
    - `tests/Unit/TestRunProbesTest.php`
    - `tests/Feature/ViteIsolationTest.php`
    - `tests/Unit/ArchTest.php`
    - `tests/Unit/AgentGuidanceTest.php`
    - `tests/Unit/ProjectRulesTest.php`
    - `tests/Unit/TemplateTestHelpersTest.php`
    - `tests/js/ai-hooks/`
    - `.ai/guidelines/project.md`
    - `.ai/hooks/check.sh`
    - `.ai/skills/page-design/`
    - `.ai/skills/quality-check/`
    - `.ai/skills/template-sync/`
    - `.claude/skills/shadcn`
    - `.claude/skills/web-design-guidelines`
    - `.claude/skills/page-design`
    - `.claude/skills/quality-check`
    - `.claude/skills/template-sync`
    - `.node-version`
    - `.npmrc`
    - `.editorconfig`
    - `.github/dependabot.yml`
    - `.ai/guidelines/deployments/core.blade.php`
    - `config/boost.php`
    - `pint.json`
    - `skills-lock.json`
    - `UPGRADING.md`
- Mixed files hold the template's tooling and the project's own changes. A template sync takes only the template's tooling hunks, merged by hand, and keeps the rest of the project's version:
    - `tests/Pest.php` (it keeps the project's own `pest()` and `uses()` configuration)
    - `tests/bootstrap.php`
    - `tests/TestCase.php`
    - `composer.json`
    - `package.json`
    - `vite.config.ts`
    - `tsconfig.json`
    - `.gitignore`
    - `phpunit.xml`
    - `.env.example`
    - `phpstan.neon` (a project only adds to `paths`)
    - `.claude/settings.json` (its hooks block is the template's)
    - `.mcp.json`
    - `.github/workflows/check.yml`
- Boost generates `CLAUDE.md` and `boost.json`, and installs Boost's own skills in `.claude/skills/`. A template sync keeps the project's version of them, and `php artisan boost:update` regenerates them.
- Everything else is the project's, including all UI and app code, within the UI rules above.
- A template-owned test holds for any UI a project has. One that fails after a project changes its UI is a template bug: report it, and do not edit it.
    - The page sweep's page lists are the exception: they are the project's. The template's defaults name the starter kit's pages, so the sweep and `tests/Feature/SweptPagesTest.php` fail by design once a project removes or moves one of them. Change the lists (`projectSweptPages()` and `projectSweptGuestPages()` in `tests/Support/*.php`, as "Test Runs" says), not the test.
    - `tests/Unit/ProjectRulesTest.php` failing on `resources/css/app.css` is not a template bug either: one of the template's hand fixes is missing, for example after the preset was applied again. Put it back as the template's version writes it (`git show template/main:resources/css/app.css`).

Syncing with the template or upstream: use the `template-sync` skill.

## Git Worktrees

- superpowers creates worktrees in `.worktrees/`, which git ignores.
- Set up a new worktree on its own: copy `.env` and give `DB_DATABASE` a name of its own (for example the app name plus the branch name), so neither its database nor its `_test` database clashes with another checkout. Then run `composer install`, `npm install`, `php artisan migrate --force` and `npm run build`.

## Database

- Development and the tests use MySQL, like production. The tests use their own database, `DB_DATABASE` with a `_test` suffix, which `tests/bootstrap.php` creates when it is missing. Never point the tests at the development database.
- MySQL must be running locally for `composer check` to pass.

## Test Runs

- Never stop processes by name: no `pkill -f`, no `killall`, no `kill $(pgrep ...)`. They also hit the test runs of other projects.
- Stop a stuck test run only by the process group of the command you started: `kill -- -<pgid>`, with the group from `ps -o pgid= -p <pid>`, and only when it differs from your own shell's group, `ps -o pgid= -p $$`. That stops Pest with it. Killing only the PID of `composer` or `php artisan test` leaves Pest running to the end of the suite, still holding the test database.
- One test run uses a test database at a time. `tests/bootstrap.php` takes a MySQL lock on it, and a second run waits `TEST_DATABASE_LOCK_WAIT` seconds (600 by default) for the lock before it gives up. `TEST_DATABASE_LOCK_WAIT=0` makes it give up at once.
- In a parallel run each process uses its own copy of the test database: the test database's name with `_test_<n>` added, such as `laravel_test_test_1`. Anything else tests share, such as another database, a folder or a configured path, must be per process too: name it with `ParallelTesting::token()`.
- A test that runs past 120 seconds fails (`phpunit.xml`). That limit cannot stop a test blocked inside a MySQL call, so on CI a wait for a table lock ends after 120 seconds with an error.
- Put your project's own Pest helper functions, custom expectations and classes in `tests/Support/*.php`. `tests/Pest.php` loads every file there. Keep `pest()` and `uses()` configuration in `tests/Pest.php`, with the rest of the suite's setup. Do not edit `tests/Pest.php` for helpers: the template's setup is in that file too, and changes to it conflict at template syncs.
- The template's own helpers are in `tests/Support/Template/`, which belongs to the template. They load after yours, and each is declared only when no function of its name exists yet, so a function of yours with the same name, in `tests/Pest.php` or `tests/Support`, replaces the template's.
- The page sweep (`tests/Browser/PageSweepTest.php`) opens the pages `projectSweptPages()` and `projectSweptGuestPages()` return, on a desktop and a phone: the first list signed in as a verified user, the second as a guest. A page fails when it answers with a status of 400 or more, does not mount the app, ends on another path, raises a JavaScript error or writes anything to the console. When `PAGE_SCREENSHOTS` is set, as `composer screenshots` sets it, the sweep also saves a screenshot of each page it opens.
- The sweep has no page list of its own. The template's defaults, in `tests/Support/Template/browser.php`, list the starter kit's pages. A `projectSweptPages()` or `projectSweptGuestPages()` of yours in `tests/Support/*.php` replaces the default, so it must list the starter-kit pages the project keeps as well as its own. Either may return `[]`, and the sweep then skips that list, but not both. `tests/Feature/SweptPagesTest.php` checks that every listed path is a GET route, and names the lists to change when one is not.
- The sweep opens every path on the test server's own host. It signs in as a user that `User::factory()` creates, with no role of its own. Some projects need more:
    - Pages on another host, such as a tenant's subdomain: in `tests/Pest.php`, give `PageSweepTest.php` a `beforeEach` that sets the host with `pest()->browser()->withHost(...)`, and an `afterEach` that resets it.
    - Pages behind a role: give the sweep's user that role there.

    Configure it with `->in('Browser/PageSweepTest.php')`, so other tests keep their own setup. Never edit the sweep itself.

## Architecture Rules

- `tests/Unit/ArchTest.php` is the only architecture test, in `tests/` and in every module's `tests/`. Its failure message names the rule and the fix.
- It runs Pest's `php`, `security` and `laravel` presets over every namespace Composer autoloads outside `vendor/` and the root `tests/`: `app/`, `database/factories/`, `database/seeders/` and every module's code.
- A module lives in `app-modules/<module>/` and is installed as a Composer path repository. Its `composer.json` maps `Modules\<Module>\` to `src/`, `Modules\<Module>\Tests\` to `tests/`, `Modules\<Module>\Database\Factories\` to `database/factories/` and `Modules\<Module>\Database\Seeders\` to `database/seeders/`. A module in `app-modules/` that Composer has not installed, or has installed as a copy rather than a symlink, fails the test: no rule would see its code.
- With modules, three more rules hold. Without `app-modules/` they are skipped.
    - A module follows the Laravel conventions the `laravel` preset checks in `app/`: models in `Models`, controllers in `Http\Controllers` ending in `Controller`, and so on.
    - The core uses nothing in a module, not even its `Contracts` or `Events`. It knows modules only through the manifest or registry they register.
    - A module uses another module only through its public namespaces: `Modules\<Module>\Contracts\` (interfaces and data other modules may call or pass) and `Modules\<Module>\Events\` (domain events other modules may listen to). Everything else in a module, such as its `Models`, `Actions` and `Http`, is its own. There are no exceptions, bridge modules included.
- Module test files have no namespace, like the root `tests/`, so no architecture rule checks them.

## CI

- After you push `main`, watch its CI run: find it with `gh run list --branch main --commit "$(git rev-parse HEAD)"`, which lists nothing until GitHub has created the run, then run `gh run watch <run-id> --exit-status`. When it fails, fix it before you merge or push anything else.
- Before merging a branch into `develop`, open a pull request and wait for its CI run to pass. The one exception is the quality-check skill's report commit, which changes only `docs/quality-checks/`.

## Generated Files

- `CLAUDE.md` is generated from this file and the Boost guidelines by `php artisan boost:update`. Edit `.ai/guidelines/project.md` and run the command; never edit it by hand.
- A project installs no skills (see "Project Rules"). The template installs its vendor skills with the skills CLI: `DO_NOT_TRACK=1 npx skills add <source> --skill <name> --agent claude-code -y`. Commit `.claude/skills/<name>` and `skills-lock.json`. `tests/Unit/AgentGuidanceTest.php` checks that every skill in `skills-lock.json` is installed.

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-react-development` when working with Inertia client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-react/core rules ===

# Inertia + React

- IMPORTANT: Activate `inertia-react-development` when working with Inertia React client-side patterns.

</laravel-boost-guidelines>
