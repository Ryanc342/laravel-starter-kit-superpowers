# Quality check: the 34 items

Six categories, one subagent each. Every item says what it checks, how to check it, and what goes in the report. The checker judges each item by reading the code and the output of standard tools; there is no fixed script and no fixed command.

## Rules for every item

- **Tools.** git (`log`, `shortlog`, `show`, `grep`, `diff`), reading code, and the project's own tools: PHPStan, Pest, Vitest, `php artisan route:list`, Composer (`outdated`, `audit`, `why`) and npm (`outdated`, `audit`, `view`). A one-off tool run without installing it into the project (`npx -y <package>@<version>`, a temporary Composer directory) is allowed where it helps; name it with its version in the evidence. Write nothing inside the repository.
- **Code in scope.** PHP under `app/`, `bootstrap/`, `database/` and `routes/`, and TypeScript under `resources/js/`. Category 5 reads `tests/` and the `*.test.ts(x)` files; the database items read `database/migrations/`; the dependency items read `composer.json`, `package.json` and the lock files.
- **Excluded from every item:** `vendor/`, `node_modules/`, `public/build/`, `bootstrap/cache/`, `storage/`, Wayfinder's generated `resources/js/actions/`, `resources/js/routes/` and `resources/js/wayfinder/`, lock files (except as dependency data), `docs/`.
- **shadcn components.** A file in `resources/js/components/ui/` whose every change came from shadcn's CLI (`add`, `apply`, `migrate`) or a sync (judge from `git log -- <file>` and, when unsure, its diff against the branch the project came from) is vendor code: never a finding for Q01–Q05 or Q25. A component someone edited by hand is project code and is checked like any other file.
- **The template's configuration.** In a project, the paths in the two lists of `.ai/guidelines/project.md` ("The template owns these paths" and "Mixed files") are the template's, not the project's: no item checks them and no finding is located in them. The one exception: Q23–Q27 and the vulnerable packages under Q30 read the dependencies `composer.json` and `package.json` declare, and those findings stay at their lines. In the template repository nothing is left out for this reason.
- **History.** Count only the project's own commits: `git log --no-merges HEAD ^<base>`, where `<base>` is `template/main` in a project and `upstream/main` in the template repository, from the later of 365 days ago and the project's first commit of its own. Q08, Q09, Q26 and Q31 count from the last report's date instead; on a first check, see each item.
- **Rankings, not thresholds.** "Large", "often" and "complex" mean high within this project, not above a fixed number.
- **Numbers that are not conclusions** (coverage, duplicate percentage, total tool warnings, total outdated packages or security alerts, how far a change spreads) may be quoted as context, never reported as a finding on their own.
- **Confidence.** `verified` when the evidence shows it for certain or reading the code confirms it; `possible` when likely but not shown. Commit messages are unreliable as labels: a history finding is `possible` until the commits themselves were read.

## 1. Hygiene (Q01–Q05)

### Q01 File and function size

- **Checks:** the largest files and functions, which attract the most defects and changes.
- **How:** count lines of code per file and per function in scope (`wc -l`, or a one-off counter such as `uvx lizard`); rank them.
- **Report:** each file or function among the ten largest, with its size and the project's median file size for scale. When a file and one of its functions both rank, one finding at the file. `verified`.

### Q02 Complexity (many branches, deep nesting)

- **Checks:** functions with many branches or deep nesting, which are slow to read and easy to break.
- **How:** rank functions by their number of branches (`if`, `case`, `&&`, `||`, `? :`, loops, `catch`) and by nesting depth, by reading or with a one-off counter. In `.tsx`, conditional rendering counts as branching.
- **Report:** the most complex functions, at most ten, each with its branch count, nesting depth and the project's medians.

### Q03 Classes that do everything, overly long functions

- **Checks:** files or functions that hold several responsibilities that could change for different reasons.
- **How:** read in full the files that are among both the largest and those with the most functions or branches, and the functions that are both long and complex. List each one's responsibilities in plain words: for a controller, the requests it answers; for a component file, each component and hook in it; for a function, its separate steps.
- **Report:** a candidate with two or more responsibilities, quoting the list as evidence. A large file with one responsibility is not a finding here (Q01 has it).

### Q04 Dead code (unused functions, files, variables)

- **Checks:** files, exports, types, enum members, methods, properties and constants nothing uses.
- **How:** for each candidate, `git grep -nw <name>` across `app`, `bootstrap`, `config`, `database`, `routes`, `resources` and `tests`. A one-off `npx -y knip` (with the Inertia pages as entry files) or PHPStan with a dead-code extension may pick candidates. Before reporting, rule out uses a search cannot see: vendor contracts and package registrations, Eloquent relations, scopes, accessors and policy abilities named in strings, factory states used by tests, properties read through serialisation, classes the container builds.
- **Report:** what survives, saying whether it is unused everywhere or only used in its own file. An unused file or exported value is `verified`; an unused type or something only tests reach is `possible`.

### Q05 Clear naming

- **Checks:** names that are abbreviations or single letters where a word would say what the thing is (`ua` for a user agent), and names that say something different from what the code does.
- **How:** search for one- and two-letter variables and parameters (`git grep -nowE '\$[a-z][a-zA-Z]?[0-9]*'` and the TypeScript equivalent), list function names, and read the largest files.
- **Report:** each such name with its line. Not findings: loop counters `i`, `j`, `k`, `e` for an event or exception, framework conventions (`cn`, `$request`, `props`). An abbreviation is `verified`; a misleading name is `possible`.

## 2. Change history (Q06–Q09)

When the project has no commits of its own in the window, mark Q06–Q09 not checked: "not enough history". A moved or renamed file counts as new at its new path: say so where it matters.

### Q06 Frequently changed files (relative to their size)

- **Checks:** files whose code changed a lot compared with their size, which predicts defects.
- **How:** `git log --numstat` over the window (see "History"): per file in scope, commits and lines added plus deleted, divided by its current lines. Rank only files at or above the project's median in both commits and lines changed, so tiny files do not lead on trivial edits.
- **Report:** the top ten, each with commits, lines changed, current lines, the window's start and the two medians.

### Q07 Hotspots (large and often changed)

- **Checks:** files that are both large and often changed, where mistakes are most likely.
- **How:** files in scope above the project's median both in commits (window) and in current lines, ranked by commits times lines.
- **Report:** up to ten such files with both numbers; fewer when fewer qualify.

### Q08 Rework: fixes of earlier fixes, and reverts

- **Checks:** fixes that changed again or undid what an earlier fix wrote, and reverted changes to code.
- **How:** since the last report's date (the whole window on a first check, for reverts only), list fix commits (`git log --format='%h %cs %s'` whose subject says fix, bug, hotfix, 修复 or 修正) and reverts (`Revert "…"`, `This reverts commit`). For a fix that touches files an earlier fix touched, read both diffs (`git show <sha> -- <files>`). Only code counts (`app`, `bootstrap`, `config`, `database`, `resources`, `routes`, `tests`).
- **Report:** one finding per pair where the later fix redoes or undoes the earlier, naming both commits (`verified` once both diffs are read), and one per revert of code. On a first check, the fix-of-fix part is not checked: say so in the item's line.

### Q09 Code rewritten soon after it was written

- **Checks:** how much of the code deleted since the last report's date had itself been written since that date.
- **How:** compare deleted lines with what earlier commits in the same period added (`git log --numstat`, `git log -p` on the files with the most deletions). On a first check, not checked.
- **Report:** never a finding. The item is clear with the share as a reference number, saying that its evidence is industry practice only (vendor research, no peer-reviewed study).

## 3. Architecture (Q10–Q16)

Build the picture of which file uses which once, for the whole category: PHP `use` lines, `X::class`, type hints and same-namespace names; TypeScript imports (a one-off `npx -y dependency-cruiser` may draw it). String references (Inertia page names, relation names) are invisible to it. Cycles Laravel creates by design (a model and its factory, observer, policy, builder or collection registered on it, models related through Eloquent relations) are conventions: Q10 and Q15 leave them out.

### Q10 Core tangle and how far a change spreads

- **Checks:** a large group of files that all depend on each other, where a change anywhere can reach everywhere.
- **How:** among the cycles that are not conventions, the largest one, when it is larger than every other and holds more than two files.
- **Report:** one finding naming its files, its size and its share of that language's files. How far a change spreads on average is context only.

### Q11 Files that always change together but do not reference each other

- **Checks:** hidden links: two files that keep changing in the same commits without one using the other, often the same rule written twice.
- **How:** from `git log --name-only` over the window, pairs of files in scope that change together in most of the commits touching either, ignoring commits that touch very many files. Drop pairs linked in a way the code shows (one uses the other, a page and the PHP that renders it by name, a model and its factory or seeder). Read the shared commits of the rest.
- **Report:** pairs (clustered when they share files) whose shared commits edit the same piece of knowledge in both. `possible` unless the diffs show the duplicate. Not findings: sweeps across many files, and knowledge already moved to one place at `HEAD`.

### Q12 Calls that skip a layer, and widely used code that keeps changing

- **Checks:** code outside `app/Http/` and `app/Providers/` that uses the HTTP layer (request, session, redirects, responses, Inertia); route closures that do a controller's work; shadcn components importing the app's pages, layouts or components; pages importing other pages; and the most widely used files changing more often than the median.
- **How:** `git grep` for `request(`, `session(`, `redirect(`, `Inertia::` and the like under `app/`; read every closure in `routes/`; read imports in `resources/js/components/ui/` and `resources/js/pages/`; rank files by how many others use them and compare with their commits in the window.
- **Report:** each place with file, line and the rule it breaks. A route closure that only returns a page, a redirect or fixed data is fine.

### Q13 Coupling: how many files a file depends on and is used by

- **Checks:** large files that depend on many other files.
- **How:** among files with more lines than the median (vendor shadcn files, as defined above, left out), rank by how many project files each one uses. Files many others use but that use little themselves (`resources/js/lib/utils.ts`) are building blocks, not risks.
- **Report:** the top ten, each with what it uses, what uses it, its lines and the median.

### Q14 Controllers and services each doing their own job

- **Checks:** classes outside `app/Models/` that build database queries themselves; controllers that hold business rules or write several models instead of taking the request, calling the code that does the work and returning; controllers or services given so many services that they coordinate unrelated work.
- **How:** `php artisan route:list --except-vendor` for routes per controller; `git grep` for `DB::` queries, `*Raw(` and query-builder chains under `app/` outside `app/Models/`; read the busiest controllers, every hit and the constructors.
- **Report:** each case quoting the lines that show it. `DB::` calls that only configure the database, and a `DB::transaction` that only wraps other calls, do not count.

### Q15 Circular dependencies

- **Checks:** files that use each other in a loop, so neither can change on its own.
- **How:** the cycles that are not conventions, leaving out the core tangle Q10 reported. Read the references that close each one.
- **Report:** one finding per cycle, naming its files and the references that close it. A cycle between controllers, services, actions, jobs or components is the important kind.

### Q16 Broken layering and architecture drift

- **Checks:** code that breaks a rule the project wrote down about where code goes or what may depend on what, and that `composer check` does not already enforce.
- **How:** the only written rules are those in `.ai/guidelines/project.md` (read for its rules, even though it is the template's file). `tests/Unit/ArchTest.php` already enforces Pest's `php`, `security` and `laravel` presets: do not check those again. Check each remaining rule with `git grep` or by reading.
- **Report:** one finding per place, naming the rule and quoting it. No written rule beyond the presets means clear.

## 4. Duplication (Q17–Q18)

A clone detector (a one-off `npx -y jscpd`) finds copied text, but a rule written twice in other words, or once in PHP and once in TypeScript, is what matters, so reading decides. A duplicate percentage is context only.

### Q17 One rule, one place (including validation written on both sides)

- **Checks:** the same piece of business knowledge (a limit, a status list, a role, a cookie name, a default) stated in two or more places; a rule only the browser enforces.
- **How:** search for literal values that appear in several files, especially in both PHP and TypeScript, and for numbers other than 0, 1, 2 (including in rule strings such as `'max:200'`); list PHP enums and constants and TypeScript unions, `as const` objects and enums; compare server validation (form requests, `validate()`, Fortify actions, `Password::`, `Rule::`) with form attributes in pages (`required`, `maxLength`, `min`, `type="email"`). A value the server sends to the page as a prop is one place, not two.
- **Report:** every place with its line and what the knowledge is. `verified` when the copies already disagree (say which is right if the code shows it) or when only the browser checks a rule; `possible` when they agree today.

### Q18 One implementation per kind of feature

- **Checks:** two or more implementations doing the same job for the business (listing with filters, confirming a delete, uploading, formatting money or dates, checking permissions), so a change must be made in each.
- **How:** list every function, method, component and route; group them by what each does for the business, not by name or folder; read each group's members side by side, with any clones jscpd found there; compare their history (`git log -- <file>`): did a fix reach one and not the other?
- **Report:** each group, every implementation with its lines, and the answer to "when one changes, must the other?". `verified` when a fix reached only one, or they give different results for the same input (show the input and both results); `possible` otherwise. Not a finding: look-alikes the business wants kept apart (say why).

## 5. Tests (Q19–Q22)

A helper a test calls is part of the test. Coverage is context only. Tool-reported test smells are unreliable: only what reading confirms is a finding. With no test files at all, report one Q19 finding ("the project has no tests") and Q20–Q22 are clear.

### Q19 Tests check business results, not surfaces

- **Checks:** behaviour (a write, a calculation, a permission, a validation rule) that tests exercise without asserting its result; tests with no assertion or only `assertTrue(true)`; pages whose data or access no test asserts; validation rules, policies and gates no test feeds input they must reject.
- **How:** read the tests; flag those whose assertions only look at the surface (status, redirect, "no errors", text on the page). For each, find the code it drives and check whether any test asserts the result: a database row, the session or auth state, mail, notifications, jobs, returned data, `assertInertia` props.
- **Report:** each behaviour with the tests that exercise it, `verified` once no assertion of its result was found anywhere. Not findings: a smoke test whose page behaviour other tests assert; a redirect that is itself the behaviour.

### Q20 How browser tests find elements

- **Checks:** browser and rendered-page tests that locate elements by CSS class, position or markup structure (`.btn-primary`, `div > form button:nth-child(2)`, XPath), which break on redesigns.
- **How:** read every selector in tests that use `visit(`, Playwright locators or Testing Library. Pest resolves `@name` to `data-testid`, a string starting with `#`, `.` or `[` as CSS, and otherwise tries id, `name`, then visible text.
- **Report:** one finding per test file listing its brittle selectors with lines, `verified`. Counts of the other kinds are context. No browser tests means clear.

### Q21 Tests that pass or fail at random

- **Checks:** tests whose result depends on timing, order or shared state.
- **How:** `git grep` tests for fixed waits (`sleep`, `->wait(`, `waitForTimeout`, `setTimeout`), timing (`microtime`, `Date.now`), `depends`, `$GLOBALS`, and clock reads without `travelTo`/`freezeTime`/`useFakeTimers`; read each. Run the PHP suite twice in random order (`vendor/bin/pest --order-by=random --random-order-seed=<seed>`) and Vitest twice shuffled (`npm run test -- run --sequence.shuffle --sequence.seed=<seed>`). Runs queue on the test database lock: give them the longest timeout. Rerun any failure alone before blaming the order.
- **Report:** a test that fails in a random order and passes alone or in the normal order, with the seed, `verified`; a test whose code depends on timing or another test, `possible` unless it failed. A suite that could not start is not checked, with its error.

### Q22 Tests tied to how the code works instead of what it does

- **Checks:** tests that mock or spy on the application's own classes and assert how often or with what they were called, call private methods through reflection, or compare whole-markup snapshots.
- **How:** `git grep` tests for `Mockery::`, `->mock(`, `->spy(`, `shouldReceive`, `->once()`, `Reflection`, `vi.mock`, `toHaveBeenCalled`, `toMatchSnapshot`; read each hit. Faking things outside the app (`Http::fake`, `Mail::fake`, a payment gateway, the clock) is fine.
- **Report:** each such test with its line, `possible` unless you can name a harmless refactor that breaks it (then `verified`).

## 6. Long-term factors (Q23–Q34)

Report production dependencies (`require`, `dependencies`) before development ones (`require-dev`, `devDependencies`). A dependency finding is located at the line that declares the package (`composer.json:NN`, `package.json:NN`, or the lock file for a package only installed through another). When the network cannot be reached, the part that needs it is not checked, with the error. Q29 is the main agent's: report it as "handled by the main agent".

### Q23 Dependencies behind within their current major version

- **Checks:** direct dependencies older than the newest release of their current major.
- **How:** `composer outdated --direct --locked --minor-only` and `npm outdated` (its "Wanted" column, for `^` ranges); check whether the constraint in `composer.json` or `package.json` allows the update or blocks it.
- **Report:** one finding per package, `verified`, with locked and newest versions and whether the constraint allows the update. A package Q30 names for a vulnerability is Q30's finding.

### Q24 Dependencies and frameworks one or more major versions behind

- **Checks:** direct dependencies with a newer major (for `0.x`, a newer minor), and PHP, Node.js, Laravel and React versions past their support dates.
- **How:** `composer outdated --direct --locked` and `npm outdated` ("Latest"); support dates from endoflife.date (`https://endoflife.date/api/<product>.json`). `@types/node` follows the Node.js major in `.node-version`, not npm's newest; in a project, `.node-version` is the template's, so leave Node.js and `@types/node` out and say so.
- **Report:** one finding per package with how many majors behind and when the newest was released, naming Laravel, Inertia, React, TypeScript, Tailwind CSS and Vite as frameworks; a runtime or framework past active support, or past security fixes (say it is a security problem too).

### Q25 Dependencies installed but not used

- **Checks:** declared packages nothing uses, packages production installs that only tests or tools use, and packages the code imports without declaring them.
- **How:** for each declared package, `git grep` its name and namespace in the code, config, `vite.config.ts`, scripts and workflows; a one-off `npx -y knip` or `shipmonk/composer-dependency-analyser` may pick candidates. Drop packages that register with Laravel and whose commands or services are used, tools loaded by name from config or scripts, drivers named in `config/`, and npm packages only shadcn components in `resources/js/components/ui/` use.
- **Report:** each survivor, `verified` when no use is found, `possible` when it might be loaded in a way you could not trace. An undeclared import is a finding of its own kind, `verified`.

### Q26 Upgrades that broke something

- **Checks:** dependency upgrades followed by a fix of what they broke. The owner's rule: an upgrade is a commit that changes `composer.lock` or `package-lock.json`; it broke something when a fix follows within 7 days.
- **How:** `git log -- composer.lock package-lock.json` over the window, and the fix commits within 7 days after each. For upgrades since the last report's date (all on a first check), read what moved (`git diff <sha>^ <sha> -- composer.lock package-lock.json`) and what the fix repaired (`git show <fix>`).
- **Report:** one finding per upgrade whose fix repairs something the upgrade changed (a new behaviour, a type or API change, a tool that started failing), `verified` when the diff ties them, `possible` when likely. Adding a new package is not an upgrade. The share of upgrades followed by a related fix is context.

### Q27 Dependencies no longer maintained

- **Checks:** packages marked abandoned or deprecated, and direct dependencies whose repository is archived or says it is unmaintained.
- **How:** `composer audit --locked` (its "abandoned" list covers every locked package), `npm view <package>@<locked> deprecated`; for the direct dependencies whose newest release is oldest, read the repository (`https://api.github.com/repos/<owner>/<repo>`: `archived`, `pushed_at`). A finished library (`clsx`) is fine.
- **Report:** one finding per package, `verified`, naming the replacement when one is given; for a transitive one, the direct dependency that brings it (`composer why`, `npm explain`).

### Q28 Complex, often and heavily changed files: where to look for vulnerabilities first

- **Checks:** the files to read first for security: complex, often changed and changed in large steps.
- **How:** rank the files in scope that changed in the window by complexity, by commits and by lines changed per commit; read the top ten first in Q30.
- **Report:** a top-ten file that handles requests, authentication, authorization, user input shown on a page, or money and permissions, when Q30 found a problem in it or its flow: one finding, `possible`, naming the Q30 finding and saying the evidence only sets the order of review. A top-ten file Q30 read without finding anything is listed in the item's line as "reviewed first, nothing found".

### Q29 Code smells and known vulnerabilities in the same files

- **Checks:** files that have both a category 1 finding (Q01–Q05) and a Q30 finding in this run.
- **How:** the main agent applies it, after deduplication (`SKILL.md`). A finding counts for every item its `item` lists; a finding that only mentions Q30 is not a security finding. Earlier reports are not read.
- **Report:** one finding per file in both lists, `possible`, naming both kinds of findings and saying it is only a pointer to review this file's smells first, with weak evidence.

### Q30 Security, by the 10 OWASP Top 10:2025 categories

- **Checks:** A01 broken access control (routes without `auth` or an ownership check, `authorize()` returning `true` where a permission is needed, mass assignment, props that leak fields, outgoing requests to URLs from input); A02 misconfiguration (debug, CSRF exceptions, trusted proxies, cookie flags, CORS); A03 supply chain (advisories, uncommitted lock files, CI installing without the lock file); A04 cryptography (secrets in plain columns, base64 as encryption, `http://`); A05 injection (raw SQL from input, `orderBy` from the request, `dangerouslySetInnerHTML`, `{!! !!}`, file paths from input); A06 insecure design (trusting a price, role, status or owner id from the browser, missing rate limits or password confirmation); A07 authentication (Fortify limits, password rules, own login code, missing `verified`); A08 integrity (unsigned links that grant something, unverified webhooks, scripts without `integrity`); A09 logging (no record of failed logins, lockouts, resets; secrets in logs); A10 exceptional conditions (swallowed errors, failing open, `@` suppression, internals shown to users).
- **How:** read Q28's files first, then walk the ten categories with `php artisan route:list --except-vendor`, `git grep` and reading; Fortify's behaviour is in `config/fortify.php` and `app/Providers/FortifyServiceProvider.php`. A03 uses `composer audit --locked` and `npm audit`, each also with `--no-dev` / `--omit=dev`.
- **Report:** each weakness with its category, file and line, and the request or action that would exploit it: `verified` when that request can be named from the code, `possible` when it depends on configuration you cannot see. Each advisory once, saying production or development, direct or transitive, and whether a fix exists within its major. The item's line names all ten categories with what was read, even when nothing was found.

### Q31 How much code a change to the database structure pulls along

- **Checks:** schema changes whose column names are spelled out across many layers, so the next rename must find and edit them all.
- **How:** commits touching `database/migrations/` since the last report's date (all in the window on a first check): read what each migration changed, which other files changed because of it, and where the code names each changed column today (`git grep -nw <column> -- app resources/js routes database ':!database/migrations'`).
- **Report:** one finding per column or table named by hand in controllers, queries, pages and TypeScript types rather than through one place (a cast, a resource, a shared type), `possible`, with the commit and today's places.

### Q32 Validation rules and database constraints agree

- **Checks:** validation rules that disagree with the columns they store into.
- **How:** read the form requests, `validate()` calls, Fortify actions and rule traits, the models' fillable fields and casts, and the migrations in order (later ones change earlier tables). Compare `required` with `NOT NULL`, `max:N` with the column length (`string()` is 255), `unique:` with a unique index, `exists:` with a foreign key, `in:` or enum rules with `enum` columns or enum casts, numeric and date rules with the column type.
- **Report:** one finding per field, `verified` once both sides are read, naming the rule and the migration lines.

### Q33 Query problems: one query per row, repeated queries

- **Checks:** a query run once per row of a list, the same query repeated in one request, all rows fetched to count or take one, and shared Inertia props that query for every page.
- **How:** run Pest with lazy loading forbidden, without changing the project: a bootstrap file in a temporary directory that requires `tests/bootstrap.php` and then calls `Illuminate\Database\Eloquent\Model::preventLazyLoading()`, passed with `vendor/bin/pest --bootstrap=<file>`. Then read the files that both loop and query, `::all()` and `->get()->count()` patterns, and `HandleInertiaRequests::share`.
- **Report:** a test failing with `LazyLoadingViolationException`, `verified`, naming the relation, model and test; a loop, repeat or wasteful fetch you can point to, `verified`; one that depends on row counts, `possible`.

### Q34 Table design: missing foreign keys, polymorphic relations, value lists in column definitions

- **Checks:** columns pointing at another table without a foreign key, polymorphic relations (`morphs`), and value lists in column definitions (`enum`, `set`), in tables the project made or changed.
- **How:** read the migrations; leave out migrations unchanged from the branch the project came from and Laravel's own tables (cache, jobs, sessions and the like). A `_id` column that holds an external id is not a foreign key. For polymorphic columns, check for `Relation::enforceMorphMap`.
- **Report:** risks to data integrity and later changes, not proven defect causes: a missing foreign key, `verified` once read (say whether the code deletes the parent); a polymorphic relation, `possible`, `verified` when no morph map is enforced; a value list, `possible` (and see Q17 when an enum or rule repeats it).
