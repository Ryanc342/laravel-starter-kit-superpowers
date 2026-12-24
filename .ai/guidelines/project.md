# Project Workflow

## Definition of Done

- A task is finished when `composer check` passes (Pint, PHPStan, Oxfmt + Oxlint, tsc, Vitest, Pest). After changing a page, a form or anything a user clicks through, also run `composer check:browser`, which builds the frontend and runs the browser tests in `tests/Browser`.
- `composer fix` applies what Pint, Oxfmt and Oxlint can fix on their own.
- While working, run the narrowest tests that cover the change (`php artisan test --compact --filter=...`, `npm run test -- <file>`).
- A Stop hook runs `composer check` when a turn ends and sends back what failed: fix it before finishing. When it says the check did not run or is still failing, run `composer check` yourself.
- UI means the pages, layouts and components under `resources/js`, and `resources/css`. The project decides what its pages show and how they are laid out.
- Look at a page only through `composer screenshots`, which saves 1440 and 390 wide screenshots of every page the sweep opens and of every `pageScreenshots()` call in `tests/Browser/Screenshots/pages`. A visible browser window (Chrome tools, `open`, the Playwright command line, headed or debug mode) interrupts whoever is at the machine.
- How much a page holds follows its purpose: what the user needs now is in view, the rest one step away.
- Before writing or changing UI, invoke the `shadcn` skill with the Skill tool: invoking it loads the project's shadcn configuration and components. Where it disagrees with `tailwindcss-development` or `inertia-react-development` on components or styling, follow `shadcn`.
- When a preset is applied, `vite.config.ts` loads the fonts the preset chose.
- Add shadcn components with its CLI, which `packageManager` in `package.json` keeps on npm. Preview with `DO_NOT_TRACK=1 npx shadcn@latest add <name> --dry-run`; when it lists a package `package.json` lacks, ask the owner to approve it first. Keep existing components by answering no to each overwrite: `yes n | DO_NOT_TRACK=1 npx shadcn@latest add <name> --yes`. Overwrite one only after reading its `--diff`.
- When you fix a quality-check report (`docs/quality-checks/`) and decide a finding is not a problem, add it to `docs/quality-checks/dismissed.md` as the report says.

## Project Rules

- Rules and checks come only from the template. A project adds none of its own: no guideline, no `.ai/rules`, no skill, no lint or static-analysis rule, no `arch()` test, and no business context in a guideline (that lives in `docs/superpowers/specs/` and the code). Tests of the project's features and the values the template asks for, such as the page sweep's lists, are the project's. Raise a needed rule with the template owner. `tests/Unit/ProjectRulesTest.php` fails on what it can see.
- `tests/Unit/ArchTest.php` is the only architecture test; its failure message names the rule and the fix. A module lives in `app-modules/<module>/`, is installed as a symlinked Composer path repository, and maps `Modules\<Module>\` to `src/`. The core uses nothing in a module, and a module uses another only through its `Contracts` and `Events` namespaces.

## Development Workflow (superpowers)

- Work through the superpowers skills: brainstorming, writing-plans, subagent-driven-development (or executing-plans), requesting-code-review, finishing-a-development-branch. Use systematic-debugging for bugs and verification-before-completion before saying anything is done.
- Invoke the `business-refactor` skill before designing or fixing anything that adds or changes a business rule, fixes and review rounds included. Redesign an old rule rather than add an exception to it.
- Write design specs to `docs/superpowers/specs/` and plans to `docs/superpowers/plans/`; they need no separate request.
- The AI decides which pages a requirement needs and gives each a line in the spec: who uses it, for what task, what matters most, how much data. Ask the developer, in business terms, only about a priority you cannot infer that would change a page.
- After changing pages, run `composer screenshots` and have a fresh subagent check the changed pages' screenshots against those lines, reporting only: purpose not met; content hidden, overlapping or cut off; what matters most hard to find.
- laravel-superpowers itself deletes its own specs and plans before the branch that wrote them merges into `develop`; a project keeps its own.
- Changes to behaviour or logic are test-driven: write the failing test first. Pure copy, styling and layout changes need no new tests.

## Branches

- `main` is what has been released; `develop` collects finished work. Work on short-lived branches cut from `develop` (`feature/<name>`, `fix/<name>`) and merge them back into `develop`, without a pull request, once `composer check` and `composer check:browser` pass. `develop` goes into `main` only as a release, when the user asks. Reviews and diffs compare against `develop`.
- Never run `composer` or `php artisan boost:update` with `-q`. After `composer update`, `require` or `remove`, check that `git status` shows no template file rewritten.
- The template-owned and mixed files are listed in `.ai/template-files.md`. Do not edit a template-owned file. A template-owned test that fails after the project changes its UI is a template bug: report it, and do not edit it. The page sweep's page lists are the project's.
- Syncing with the template or upstream: use the `template-sync` skill.

## Git Worktrees

- superpowers creates worktrees in `.worktrees/`, which git ignores.
- Set up a new worktree on its own: copy `.env` and give `DB_DATABASE` a name of its own (for example the app name plus the branch name), then run `composer install`, `npm install`, `php artisan migrate --force` and `npm run build`.

## Database

- Development and the tests use MySQL, which must be running for `composer check`. The tests use `DB_DATABASE` with a `_test` suffix; never point them at the development database.

## Test Runs

- Stop a stuck test run only by the process group of the command you started: `kill -- -<pgid>`, with the group from `ps -o pgid= -p <pid>`, and only when it differs from your shell's (`ps -o pgid= -p $$`). Stopping processes by name, or only the PID of `composer`, also hits other projects' runs or leaves Pest holding the test database.
- Parallel Pest gives each process its own test database. Anything else tests share, such as a folder or a configured path, must be per process: name it with `ParallelTesting::token()`.
- Put the project's Pest helpers, custom expectations and classes in `tests/Support/*.php`, which `tests/Pest.php` loads. Keep `pest()` and `uses()` configuration in `tests/Pest.php`, and do not edit it for helpers.
- The page sweep (`tests/Browser/PageSweepTest.php`) opens the pages `projectSweptPages()` (signed in) and `projectSweptGuestPages()` (guest) return. When the project adds, removes or moves a page, define or change these functions in `tests/Support/*.php`; they replace the template's defaults, so list the starter-kit pages the project keeps too.
- For pages on another host or behind a role, give `PageSweepTest.php` a `beforeEach` (and an `afterEach` that resets it) in `tests/Pest.php` with `->in('Browser/PageSweepTest.php')`, setting the host with `pest()->browser()->withHost(...)` or the sweep user's role. Never edit the sweep itself.

## CI

- CI runs only when `main` is pushed. After pushing `main`, find its run with `gh run list --branch main --commit "$(git rev-parse HEAD)"` (empty until GitHub creates it) and run `gh run watch <run-id> --exit-status`. When it fails, fix it before you merge or push anything else.

## Generated Files

- `php artisan boost:update` generates `CLAUDE.md` from this file and the Boost guidelines. Edit `.ai/guidelines/project.md` and run the command; never edit `CLAUDE.md` by hand.
- The template installs its vendor skills with `DO_NOT_TRACK=1 npx skills add <source> --skill <name> --agent claude-code -y` and commits `.claude/skills/<name>` and `skills-lock.json`. `tests/Unit/AgentGuidanceTest.php` checks that every skill in `skills-lock.json` is installed.
