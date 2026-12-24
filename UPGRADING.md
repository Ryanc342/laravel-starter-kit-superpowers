# Upgrading

What to do in a project started from laravel-superpowers after it merges a template version. There is one section per version (`sp-vX.Y.Z` tag), newest first. Do what every section newer than the version you were on lists, oldest first. The `template-sync` skill (`.ai/skills/template-sync/`) has the steps for the merge itself. Sections before sp-v3.1.0 are in git history (`git show sp-v4.1.1:UPGRADING.md`).

## sp-v5.5.0

The last version of this template with Inertia and the starter kit. After it, `template/main` moves to a new template with an API and its own React app, and a project of this one cannot sync to it. It stays on `sp-v5.*`, which gets security fixes only.

- **Sync to this version before you sync to anything newer.** Its `template-sync` skill recognises the new template and stops; the older skill does not, and would merge it. If `git show template/main:composer.json | grep inertiajs/inertia-laravel` prints nothing, merge the tag `sp-v5.5.0` instead of `template/main`.
- Packages with known security problems are updated in `composer.lock`. The project's own lock file does not come from the template: run `composer audit --locked`, then `composer update <the packages it names> --no-scripts` with the packages Composer asks for beside them (Guzzle needs `guzzlehttp/psr7` and `guzzlehttp/promises`), `php artisan package:discover`, and the checks.

The template skill `ui-ux-design` and its three-step workflow are gone. `.ai/guidelines/project.md` keeps only the basic UI rules: invoke `shadcn` before writing or changing UI, add components with its CLI, load the preset's fonts, and look at pages only through `composer screenshots`, never a visible browser window.

- Step 2 of the template sync takes `tests/Unit/ProjectRulesTest.php` and `.ai/guidelines/project.md`. Delete `.ai/skills/ui-ux-design/` and `.claude/skills/ui-ux-design`, and remove `ui-ux-design` from the skills of `boost.json` by hand. Then run `php artisan boost:update` and `composer check`.
- Nothing built under the workflow needs undoing.
- `tests/Unit/ProjectRulesTest.php` now fails when the project has `app-modules/` and the `paths` of `phpstan.neon` lack it. Add `- app-modules/` under `paths` before running `composer check`.
- `.claude/settings.json` denies `Bash(pkill *)` and `Bash(killall *)`. Merge the two entries into the project's `permissions.deny` (step 4 of the sync).
- CI runs only on pushes to `main`: merge the template's `on:` hunk of `.github/workflows/check.yml`. Branches merge into `develop` once `composer check` and `composer check:browser` pass, without a pull request.
- The lists of template-owned and mixed files moved from `.ai/guidelines/project.md` to `.ai/template-files.md`, which the template owns. The `template-sync` skill you run for this sync is the project's old one, so in its steps 2–4 read the project's lists with `git show HEAD:.ai/guidelines/project.md` and the template's with `git show MERGE_HEAD:.ai/template-files.md`, and take `.ai/template-files.md` whole in step 2. In its step 7, merge into `develop` without a pull request: CI no longer runs on pull requests.
- `.ai/guidelines/project.md` keeps only facts and workflow triggers; rules a check already enforces with its own message are gone from it. `config/boost.php` excludes Boost's `pint/core` guideline. Step 2 of the sync takes both; then run `php artisan boost:update`, `composer check` and `composer check:browser`.
- The page sweep now also fails when a page is wider than the screen or has text cut off by a hidden overflow. Fix the project's pages; report a finding that comes from inside a shadcn component to the template.
- The page sweep also opens a test-only page, `resources/js/pages/template/component-gallery.tsx`, once for each file in `resources/js/components/ui` and checks that component the same way; `tests/Unit/ComponentGalleryTest.php` fails when a component has no example there. Step 2 of the template sync takes both files. A component the project adds with the shadcn CLI needs an example in the gallery: report it to the template.
- `.ai/guidelines/project.md` gains three rules for pages: the AI decides which pages a requirement needs and writes one line per page in the spec (who, what task, what matters most, how much data); how much a page holds follows its purpose; after changing pages, a fresh subagent checks the `composer screenshots` against those lines. Step 2 of the template sync takes the file; run `php artisan boost:update` afterwards.

## sp-v5.4.0

A new template skill, `business-refactor`, points out business-rule problems with Invariant, Domain Model and Accidental Complexity Analysis: invariants that are violated or scattered across operations, homonyms and duplicate concepts, detours, special-case accretion and dead rules. It only points problems out; fixes go through the normal workflow. `.ai/guidelines/project.md` has agents invoke it before designing or fixing anything that adds or changes a business rule, for the rules that change touches. When the owner asks for a business refactor of the whole project, it writes a list to `docs/business-refactor/` and commits it like a quality-check report.

- Step 2 of the template sync takes `.ai/skills/business-refactor/`, `.claude/skills/business-refactor`, `tests/Unit/ProjectRulesTest.php` and `.ai/guidelines/project.md`. Merge the `business-refactor` entry into the skills of `boost.json` by hand. Then run `php artisan boost:update` and `composer check`.

The template's front-end design rules are replaced by one workflow, the template skill `ui-ux-design`: think it through, build it, look at the screenshots and fix. Its 27 design areas, in `references/domains.md`, are what each decision rests on. `.ai/guidelines/project.md` has agents use it for any change a user can see or click, small ones included: step 1 while brainstorming, step 2 while building, step 3 before reporting done and in every review of a UI diff. Opus does steps 2 and 3. The old limits are gone: the preset is a starting point, a page that needs another colour or size adds it to the theme, and a shadcn component that does not fit is edited or replaced by one of the project's own.

- Step 2 of the template sync takes `.ai/skills/ui-ux-design/`, `.claude/skills/ui-ux-design`, `tests/Unit/ProjectRulesTest.php`, `skills-lock.json` and `.ai/guidelines/project.md`. Delete `.ai/skills/page-design/`, `.claude/skills/page-design` and `.claude/skills/web-design-guidelines/`. In the skills of `boost.json`, replace `page-design` with `ui-ux-design` by hand. Then run `php artisan boost:update` and `composer check`.
- The preset lock, the ban on editing `resources/js/components/ui/` and the rule that `resources/css/app.css` holds only the four hand fixes are gone, and `ProjectRulesTest.php` no longer checks the hand fixes. Keep them: the CJK fallback and tabular numbers still help.
- Nothing done earlier to follow the old rules, such as a component put back to what the CLI writes, needs undoing. A page changes under the new workflow when a task next touches it.
- The template now applies the shadcn preset `b1aIuOvo0` (Luma, stone, blue, Figtree, large radius) as the starting point of new projects. A project keeps the preset it has.

## sp-v5.3.0

Agents look at pages only through `composer screenshots`, never a visible browser window. It builds the frontend and runs the browser tests headless with `PAGE_SCREENSHOTS` on: the sweep saves every page it opens, and `pageScreenshots()` calls in a page's own browser test save its states, each at 1440 and 390 wide, in `tests/Browser/Screenshots/pages`. `page-design` asks for those tests, and `.claude/settings.json` denies the Chrome tools, the commands that open a browser window and any command with `--headed` or `--debug`. With the switch off, `composer check:browser` saves nothing and runs as before.

- Step 2 of the template sync takes `tests/Support/Template/browser.php`, `tests/Browser/PageSweepTest.php`, the new `tests/Browser/PageScreenshotsTest.php`, `tests/Unit/ProjectRulesTest.php`, `.ai/skills/page-design/` and `.ai/guidelines/project.md`. Merge by hand the `screenshots` script of `composer.json` (with its description) and the `permissions.deny` block of `.claude/settings.json`. Then run `php artisan boost:update`, `composer check` and `composer check:browser`.
- `tests/Unit/ProjectRulesTest.php` now fails on a test, a Composer script or a workflow that uses headed or debug mode, and on a missing entry of the template's `permissions.deny`. Remove the headed or debug mode from the project's test.

## sp-v5.2.0

Pest runs in parallel, one process per core, in `composer check` (the browser tests in `composer check:browser` stay one at a time: in parallel they were 15% slower on CI's two cores), and a test that runs past 120 seconds fails. CI keeps MySQL's data in memory, ends a wait for a table lock after 120 seconds and stops the `composer check` job after 120 minutes. The checks are the same; they take fewer CI minutes, and a stuck test no longer runs a job to GitHub's six-hour limit.

- Step 2 of the template sync takes `tests/Feature/TestTimeLimitTest.php`, `tests/Unit/TestRunProbesTest.php`, `tests/Feature/TestDatabaseTest.php` and `.ai/guidelines/project.md`. Merge the template's hunks of `phpunit.xml` (`enforceTimeLimit`, `failOnRisky` and the four 120-second limits), `composer.json` (`--parallel` in `check`), `tests/bootstrap.php` and `.github/workflows/check.yml` (`--tmpfs /var/lib/mysql`, `timeout-minutes: 120` and the "Stop table lock waits after two minutes" step in both jobs). Then run `php artisan boost:update`, `composer check` and `composer check:browser`.
- Tests that share anything besides the main test database fail in parallel, or hang: each process gets its own copy of the test database (its name plus `_test_<n>`, such as `laravel_test_test_1`), but another database, a folder or a configured path is shared unless the test names it with `ParallelTesting::token()`. Make each per process. A test that rebuilds the schema (`migrate:fresh`) on its own connection must still use its process's database.
- `php artisan test --parallel` hands the `.env` values to the processes it starts. A project guard that refuses to run tests against the local app's data can stop the run; point those settings at the checkout's test folders in the process environment, as the guard asks.
- `failOnRisky` fails a risky test, which is how a test cut off at 120 seconds fails. Other risky tests now fail too, and Pest names the reason next to the test: a test that performs no assertion, one that leaves an error or exception handler set or removed (code that calls `set_error_handler` or registers Monolog's or an error tracker's handler), and one that leaves an output buffer open or closes one it did not open. Add the assertion, or restore the handler or buffer in the test. A test that needs more than 120 seconds fails: split it or make it faster.
- Older parallel runs left databases named the test database plus `_test`, and plus `_test_test_<n>`, behind (`laravel_test_test`, `laravel_test_test_test_1`). They may be dropped.

## sp-v5.1.0

`tests/Unit/ArchTest.php` checks business modules in `app-modules/` (internachi/modular, `Modules\<Module>\`): a module must be installed by Composer as a symlink, follows the Laravel conventions the `laravel` preset checks in `app/`, is not used by the core (not even its `Contracts` or `Events`), and uses another module only through that module's `Contracts\` and `Events\`. `tests/Unit/ProjectRulesTest.php` also finds `arch()` tests in `app-modules/*/tests`. A project without `app-modules/` is not affected: the module rules are skipped.

- Step 2 of the template sync takes the new `tests/Unit/ArchTest.php`, `tests/Unit/ProjectRulesTest.php` and `.ai/guidelines/project.md` ("Architecture Rules" describes the module layout and the rules). Then run `php artisan boost:update` and `composer check`.
- A project with modules: fix what `composer check` reports. Its message names the rule, the classes or the file, and the fix. Move a class that breaks a Laravel convention to where Laravel expects it (an enum outside `Enums`, for example). Move what another module or the core needs from a module into that module's `Contracts` or `Events`. Remove any `arch()` test in a module's `tests/`.

## sp-v5.0.0

The template drops Codex, rewrites the Stop hook, slims `quality-check`, moves the sync steps into a new skill and tightens the lint, static-analysis and dependency settings. It is a major version: `tests/Unit/ProjectRulesTest.php` now also checks `pint.json`, `phpstan.neon` and `boost.json`, so `composer check` fails until the project does the steps below.

- Codex is gone. Delete `.codex/`, `AGENTS.md` and `.agents/`. In `boost.json`, leave only `claude_code` in `agents`. `.claude/skills/shadcn` and `.claude/skills/web-design-guidelines` are real directories now: step 2 takes them and `skills-lock.json` whole, so do not reinstall them with `npx skills add`.
- Step 2 of the template sync takes, among others, the new `.ai/hooks/check.sh`, `tests/js/ai-hooks/`, `.ai/guidelines/project.md`, `config/boost.php`, `skills-lock.json` and `tests/Unit/ProjectRulesTest.php`. In step 4, take the template's `hooks` block of `.claude/settings.json`: it now has `PostToolUse` (matcher `Edit|Write|MultiEdit|NotebookEdit`) and `Stop`, and no `SessionStart`. The old state files are not used any more and may be deleted: `claude-check-passed` in each worktree's git directory, and the `claude-check` directory in the repository's common git directory (`git rev-parse --git-common-dir`). Keep `claude-check-pass`, which the new hook writes.
- `quality-check` is slimmer: its `scripts/` and old references are replaced by `references/checklist.md`. Delete the five tests `tests/Unit/QualityCheckDepsTest.php`, `QualityCheckHistoryTest.php`, `QualityCheckScopeTest.php`, `QualityCheckSkillTest.php` and `QualityCheckSnippetsTest.php`, and take `.ai/skills/quality-check/` and its link whole.
- There is a new template skill, `template-sync`. The sync steps are no longer in `project.md`. Take `.ai/skills/template-sync/` and its link `.claude/skills/template-sync`, add `template-sync` to the skills in `boost.json`, and run `php artisan boost:update`. `ProjectRulesTest` lets `boost.json` list only Boost's own skills and the template's.
- `pint.json`, `.npmrc`, `.editorconfig`, `.github/dependabot.yml` and `.ai/guidelines/deployments/core.blade.php` are template-owned now: take them whole. `pint.json` must be `{"preset":"laravel"}`; after taking it, run `composer fix`. `phpstan.neon` may not be loosened: level 7 or higher, or `max`, the template's `includes` and paths, and no `ignoreErrors`, `excludePaths` or baseline. Replace each `ignoreErrors` entry with an inline `@phpstan-ignore <identifier>` that says why.
- `composer.json`: `php` is `^8.4` and `laravel/framework` is `^13.44.1`. `package.json`: `concurrently` and the two `@rollup` packages are removed, `@types/node` is `^24`, `vite-plus` is `1.9.0`, and `vite` is overridden with `npm:@voidzero-dev/vite-plus-core@8.4.0`. `tsconfig.json` has `"types": ["node"]`, `vite.config.ts` sets `lint.options.typeAware` (and no `typeCheck`), and `package.json` keeps `"types:check": "tsc --noEmit"`, which `composer.json`'s `check` runs after `npm run check`. In `vite.config.ts` also take the `fmt.overrides` YAML block and the removed ignore entries. Merge these by hand in step 4, and resolve the lock files by the `template-sync` skill's rules. YAML files are formatted with 2 spaces, so reindent `pnpm-workspace.yaml` if the project has one. CI installs Composer packages with `ramsey/composer-install`: take `.github/workflows/check.yml`'s change.
- `project.md` has new rules: a rule overrides a skill, a new npm package is approved from `shadcn`'s `--dry-run`, the fonts in `vite.config.ts` follow the preset, a pull request's CI must pass before it merges into `develop`, and reviews compare against `develop`. A project that applied a preset: make the font loading in `vite.config.ts` the preset's fonts.
- `tests/Browser/PageSweepTest.php` reads the browser log through the `pest-plugin-browser` 5.3 binding. Step 2 takes it whole. In `composer.json`, raise `pestphp/pest-plugin-browser` to `^5.3`, then run `composer update pestphp/pest-plugin-browser --no-scripts`.
- `cn` comes from the `cn` package, which shadcn's components import: `resources/js/lib/utils.ts` is `export { cn } from 'cn';`, and `clsx` and `tailwind-merge` are gone from `package.json`. The rule that asked for approval to migrate is removed from `project.md`. A project that has not migrated: run `DO_NOT_TRACK=1 npx shadcn@latest migrate cn resources/js --yes` and `npm uninstall clsx tailwind-merge`. `cn` merges two classes differently from `tailwind-merge`: a later text size drops an earlier `leading-*` (`CardTitle` with `text-xl` loses its `leading-none`; the template's `auth-card-layout.tsx` now passes `text-xl leading-none`), and `sr-only` no longer drops an earlier padding. Check the project's own call sites for both.
- shadcn's components import Radix from the single `radix-ui` package. The template ran `DO_NOT_TRACK=1 npx shadcn@latest migrate radix --yes`, which rewrote the imports in `resources/js/components/ui/`, and replaced the thirteen `@radix-ui/react-*` packages in `package.json` with `radix-ui` `^1.8.3`. A project that has not migrated: run the same command, then `npm uninstall` every `@radix-ui/react-*` package once `grep -rn "@radix-ui/" resources/js` finds nothing, and set `radix-ui` to `^1.8.3` (the command writes `latest`).
- The template ships every component shadcn's registry has for its style, at the registry's current version, so agents use a component instead of writing a control by hand. It ran `yes n | DO_NOT_TRACK=1 npx shadcn@latest add --all --yes`, then `DO_NOT_TRACK=1 npx shadcn@latest add --all --overwrite --yes` to bring the starter kit's own components up to date, and left out `form` (React Hook Form; pages use Inertia's `<Form>` and `useForm`) and `native-select` (the browser draws its open list, unlike every other control; use `select`). New packages: `@base-ui/react`, `@shadcn/react`, `cmdk`, `date-fns`, `embla-carousel-react`, `next-themes`, `react-day-picker`, `react-resizable-panels`, `recharts` and `vaul`. A project that has not done this: run the same two commands, delete `resources/js/components/ui/form.tsx`, `resources/js/components/ui/native-select.tsx` (move any page that uses `NativeSelect` to `Select`) and the extra `resources/js/hooks/use-mobile.ts` they write, `git checkout resources/css/app.css` (the commands add a second `@theme` block), and take the template's `package.json` dependencies. A project that applied a preset runs `shadcn apply` with its preset again afterwards, then puts back the four hand fixes.
- Toasts the server flashes show again, and follow the app's appearance setting. The starter kit called `useFlashToast()` inside `components/ui/sonner.tsx`; overwriting that file with shadcn's version dropped the call, and its `next-themes` theme ignores the app's setting. The template now renders `<AppToaster />` (`resources/js/components/app-toaster.tsx`) in `app.tsx` instead of `<Toaster />`: it calls `useFlashToast()` and passes the app's resolved appearance as `theme`. `tests/Browser/FlashToastTest.php` covers both. A project whose `sonner.tsx` came from the CLI: take `app-toaster.tsx` and the `app.tsx` change, and remove any `useFlashToast()` call it added elsewhere, or every toast shows twice.
- Then run `php artisan boost:update`, `composer check` and `composer check:browser`.

## sp-v4.1.1

`tests/Feature/ViteIsolationTest.php` opens the home page (`route('home')`) instead of the sign-in page, so it passes in a project that has removed sign-in.

- Step 2 of the template sync takes the new test. Then run `composer check`.

## sp-v4.1.0

There is a new template skill, `page-design`. Agents use it by themselves when they create a page, change how one is laid out or add something to one. It covers what the preset and shadcn leave open: what leads, what is left out, size, grouping, space and words. Pages that exist stay as they are until a task changes them.

- Step 2 of the template sync takes the skill, its links and the new `.ai/guidelines/project.md`. Then run `php artisan boost:update`, `composer check` and `composer check:browser`.
- Laravel before 13.44.1 has a high-severity vulnerability (CVE-2026-142610), and CI's dependency audit fails on it. The sync keeps the project's `composer.lock`, so run `composer update laravel/framework --no-scripts`, then `php artisan package:discover`.

## sp-v4.0.1

A `web-design-guidelines` finding whose fix would add anything to `resources/css/app.css` beyond the template's four hand fixes is now neither fixed nor reported, like one that would change the preset or `resources/js/components/ui/`. Examples are `color-scheme`, `touch-action`, `text-wrap: pretty`, a reduced-motion block, autofill and print styles.

- Remove every such rule a project added to `app.css`, so that it holds only what the preset writes and the four hand fixes.
- Step 2 of the template sync takes the new `.ai/guidelines/project.md`. Then run `php artisan boost:update`, `composer check` and `composer check:browser`.

## sp-v4.0.0

A project adds no rule or check of its own any more. Every rule and check comes from the template, and a problem that needs one is fixed in the template and synced down. Colours and style come only from the project's shadcn preset, the only additions to `resources/css/app.css` are the template's four hand fixes, and files in `resources/js/components/ui/` are never edited. "Project Rules" and "Definition of Done" in `.ai/guidelines/project.md` say it in full.

It is a major version: the new test, `tests/Unit/ProjectRulesTest.php`, fails `composer check` in every project until the project is cleaned up as below.

- Step 2 of the template sync now takes `.ai/guidelines/project.md`, `skills-lock.json`, `config/boost.php` and `tests/Unit/ProjectRulesTest.php` whole. The project's own sections of `project.md` and the skills it recorded in `skills-lock.json` are dropped on purpose.
- Remove every rule and check of the project's own, for example: `.ai/guidelines` files other than `project.md` and `deployments/core.blade.php`, `.ai/rules/`, skills of its own in `.ai/skills` and their links in `.claude/skills` and `.agents/skills`, skills the project installed itself, the lint `plugins`, `jsPlugins`, `rules`, `overrides` and `categories` in `vite.config.ts`, Oxlint config files such as `.oxlintrc.json`, tests that check how code is written rather than what a feature does, and the project's own `arch()` tests, safety ones included, such as a tenant-isolation test like `tests/Unit/BackOfficeArchTest.php`: `tests/Unit/ArchTest.php` is the only architecture test. Examples from the audit: tests of contrast, button `type`, fonts, cursors, `theme-background`, and "rebuilt files". Dev dependencies only they used, such as `eslint-plugin-jsx-a11y`, go too, once the owner approves the package change.
- In `app.css`, put every value the preset sets back to the preset's: re-apply the preset's theme, or compare with the commit that applied it. Remove colour tokens the preset does not define and nothing uses. Add the four hand fixes as the template's `app.css` writes them: the CJK fallback right after the first family of `--font-sans`, `font-variant-numeric: tabular-nums;` on `body`, the pointer cursor on buttons, and a single `@theme` block.
- Put every file in `resources/js/components/ui/` back to what the CLI writes: read its `--diff`, then overwrite it. A page that relied on an edit moves to another shadcn component or does without.
- Then run `php artisan boost:update`, `composer check` (the new test lists what is left) and `composer check:browser`.

A project on sp-v3.3.0 does these steps during the template sync and has nothing else to do.

## sp-v3.3.0

There is a new template skill, `quality-check`. It checks the whole codebase against 34 fixed quality items and writes a dated report under `docs/quality-checks/`, for the owner and for the AI that fixes the problems. A developer triggers it by hand, by asking for a quality check of the whole codebase. An agent never runs it as part of a task, a review, a fix or a feature.

Three steps of the template sync bring it in:

- Step 2 takes its paths from the new "The template owns these paths" list: `.ai/skills/quality-check/`, its links `.claude/skills/quality-check` and `.agents/skills/quality-check`, and its five tests, `tests/Unit/QualityCheckHistoryTest.php`, `QualityCheckSkillTest.php`, `QualityCheckDepsTest.php`, `QualityCheckScopeTest.php` and `QualityCheckSnippetsTest.php`. Only `.ai/skills/quality-check/` is the template's, not the rest of `.ai/skills/`: a skill of the project's own there stays as it is.
- `.ai/guidelines/project.md` is mixed, so steps 2 and 3 leave it as the merge left it. In step 4, take two hunks of the template's version by hand. The first is the new "Definition of Done" bullet that begins "When you fix problems from a quality-check report". The second is the new lines of "The template owns these paths": the five `tests/Unit/QualityCheck*Test.php` files, `.ai/skills/quality-check/`, `.agents/skills/quality-check` and `.claude/skills/quality-check`. The skill reads that list, and the list under "Mixed files hold", in the project's own `project.md` at run time. In a project, the skill leaves both lists' paths out of the check, as the template's configuration, apart from the dependencies `composer.json` and `package.json` declare. Until the list names `.ai/skills/quality-check/`, the skill stops and asks for this sync, because it would otherwise check the template's configuration and ask the project to change it.
- Step 6, `php artisan boost:update`, installs the skill for both agents.

`docs/quality-checks/` belongs to the project: its reports and its `dismissed.md` are the project's own, and the template sync never touches them.

A project on sp-v3.2.0 does these steps during the template sync and has nothing else to do.

## sp-v3.2.0

Components from shadcn CLI 4.23 import `cn` from the `cn` package, while the starter kit's `resources/js/lib/utils.ts` builds `cn` from `clsx` and `tailwind-merge`. The project rules now tell agents to ask for approval to migrate when a component they add brings the `cn` package.

- `.ai/guidelines/project.md` is mixed. In step 4 of the template sync, take the new "Definition of Done" bullet that begins "If a component the CLI adds brings the `cn` package" by hand. A project whose `lib/utils.ts` already re-exports `cn` from the package has nothing to migrate.

A project on sp-v3.1.0 does this during the template sync and has nothing else to do.

## sp-v3.1.0

The project rules now tell agents when to use the two vendor skills: `shadcn` before writing or changing UI, and `web-design-guidelines` before a task that changed UI is reported done and in every review of a diff that changes UI. Until now, agents used them only when a plan or a prompt named them.

Both steps belong to step 4 of the template sync, where the mixed files are merged by hand:

- `.ai/guidelines/project.md` is mixed. In step 4 of the template sync, take the template's three "Definition of Done" bullets that begin "The template owns no UI code. Its only UI rules", "UI here means" and "Invoke the `web-design-guidelines` skill". They replace the old bullet "The template owns no UI code and no UI rules".
- In the same step, if the project already tells agents to use these skills, in `.ai/guidelines/project.md`, a skill of its own or `.ai/rules`, remove what the new bullets now say. Edit the source file, never a copy that Boost generates in `CLAUDE.md`, `AGENTS.md`, `.claude/skills` or `.agents/skills`. Keep only what is the project's own, such as its preset or how its components are wired. If a whole rule file in `.ai/rules` goes, run `php artisan boost:index-rules`.

Step 6 of the sync, `php artisan boost:update`, then regenerates the copies. A project on sp-v3.0.1 does both steps during the template sync and has nothing else to do.
