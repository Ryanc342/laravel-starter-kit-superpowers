---
name: template-sync
description: Use when the user asks to sync the project with the laravel-superpowers template (template/main), or, in laravel-superpowers itself, to merge laravel/react-starter-kit (upstream). Never during other work.
---

# Template sync

The lists of template-owned and mixed files are in `.ai/template-files.md`. A project's version from before that file existed keeps them in `.ai/guidelines/project.md`, under "Template-owned and mixed files".

## Template sync

- Projects started from laravel-superpowers have a `template` remote. Template updates come only from `template/main`, and they bring in tooling only. Never merge the template straight into `main`.
- Upstream's UI and app changes no longer reach a project through the template. A project that wants one takes it from laravel/react-starter-kit itself.
- Sync in this order:
    1. Fetch the template, read its upgrade notes, and merge it:
        - Fetch the template's `main` and its `sp-v*` tags: `git fetch template main 'refs/tags/sp-v*:refs/tags/sp-v*'`. Never pass `--force` when you fetch the template's tags: it would rewrite the project's own tags of the same names.
        - Is `template/main` still the template this project came from? `git show template/main:composer.json | grep inertiajs/inertia-laravel` prints a line when it is. When it prints nothing, `template/main` holds the new template, without Inertia and the starter kit: a project cannot sync to it, and merging it would take the project apart. Do not merge it. Take the newest version of the old template instead, which gets security fixes only: `git tag -l 'sp-v5.*' --sort=-v:refname | head -1`. Read `<that tag>` for `template/main` in every step below. When the project already has it (`git merge-base --is-ancestor <that tag> HEAD`), stop and tell the user that there is nothing newer for this project.
        - Read the template's `UPGRADING.md` (`git show template/main:UPGRADING.md`) and do what it lists for each template version (`sp-vX.Y.Z` tag) newer than the last one merged. Some of its steps change the steps below, among them how the lock files are resolved.
        - Cut `chore/sync-template-<YYYY-MM-DD>` from `develop` and run `git merge --no-ff --no-commit template/main`. Without `--no-ff`, git fast-forwards when `develop` is behind the template: there is then no `MERGE_HEAD`, and the template's whole tree, its UI included, is already on the branch.
    2. Take the template's version of every template-owned path.
        - The paths are two lists put together, so the tooling the template dropped goes too: the "The template owns these paths" list in the project's version from before the merge (`git show HEAD:.ai/template-files.md`, or, when `HEAD` has no such file, the same list in `git show HEAD:.ai/guidelines/project.md`), and the list in the template's new version (`git show MERGE_HEAD:.ai/template-files.md`). Read them from `HEAD` and `MERGE_HEAD`, not the working tree: the merge has already changed both files there. The mixed files of both versions, which steps 3 and 4 use, come from the same places.
        - A project's version from before sp-v3.0.0 has no such list. Use the paths that the sp-v3.0.0 entry names instead (`git show sp-v4.1.1:UPGRADING.md`). Never use an older ownership sentence or table: they named UI paths and whole folders.
        - A path the template's new version lists as mixed stays mixed, even if an old list named it. A path it lists as template-owned is taken whole, even if an old list named it mixed.
        - Restore each path `MERGE_HEAD` has (`git ls-tree -r --name-only MERGE_HEAD -- <path>` prints it): `git restore --source=MERGE_HEAD --staged --worktree -- <each such path>`.
        - Remove each path it lacks: `git rm -r -q --ignore-unmatch -- <each such path>`. `git restore` cannot remove them. It stops, and restores nothing, at a path the merge already deleted, at one that neither side has, and at one left in conflict because the project changed what the template deleted.
    3. Put every other path back to the project's version, including files the merge changed cleanly, added or deleted. Run this step from the repository root: `git diff` prints paths from the root, and `.` covers the whole tree only there. First stage every path the merge left in conflict, markers and all (`git diff --name-only --diff-filter=U` lists them): `git add -A -- <each such path>`. `git restore` stops, and restores nothing, while a path is still in conflict that it leaves out or that `HEAD` lacks, such as a file the project deleted and the template changed. Then run `git restore --source=HEAD --staged --worktree -- . ':!<each path of step 2>' ':!<each mixed file of both versions>'`.
    4. Merge the mixed files by hand: keep the project's own changes, take only the template's tooling hunks, and leave no conflict marker behind. Step 3 staged the conflicted ones, so they no longer show as unmerged: `git grep -l '^<<<<<<<' -- <each mixed file>` finds them.
    5. Resolve the lock files as the next two rules say.
    6. Run `php artisan boost:update`.
    7. Run `composer check` and `composer check:browser`, then merge the branch into `develop`.
- For `composer.lock`, start from the project's version, which step 3 puts back. Then run `composer update <the packages whose constraints the template changed> --no-scripts`, then `php artisan package:discover` and `php artisan boost:update`. Never add `-W`. When other packages must move too, use `--with-dependencies` and name the package.
- Treat `package-lock.json` the same way: start from the project's version, merge `package.json` by hand, then run `npm update <the packages the template changed>`. Never add `--force` or `--legacy-peer-deps`.

## Upstream sync

- Only laravel-superpowers has an `upstream` remote (laravel/react-starter-kit). Merge its updates on a branch of their own, in this order:
    1. Run `git fetch upstream`, cut `chore/sync-upstream-<YYYY-MM-DD>` from `develop` and run `git merge --no-ff --no-commit upstream/main`.
    2. Resolve the conflicts as the next rule says.
    3. Apply the template's preset again, because taking upstream's `components.json` and `resources/` puts the starter kit's look back:
        - Run `DO_NOT_TRACK=1 npx shadcn@latest apply b1aIuOvo0 --yes`. It has no dry run: afterwards `git diff package.json` shows the packages it added. It adds `shadcn` and `@fontsource-variable/figtree`, which the template does not keep; any other new package needs the owner's approval, or undo the command.
        - Copy `node_modules/shadcn/dist/tailwind.css` into `resources/css/app.css` in place of its `@import "shadcn/tailwind.css"`, under the comment the template's version has, and merge its `@theme` blocks and the preset's into a single `@theme inline` block. Delete the `@fontsource-variable/figtree` import and any duplicate `@import`. Then `npm uninstall shadcn @fontsource-variable/figtree`.
        - Keep `vite.config.ts` loading the preset's font with `bunny()`, and use the same family name first in `--font-sans`, followed by the CJK fallback `'PingFang SC', 'Hiragino Sans GB', 'Microsoft YaHei', 'Noto Sans SC'`. Put back `font-variant-numeric: tabular-nums;` on `body`, `cursor: pointer` on buttons that are not disabled, and any value the template added to the theme.
        - The command rewrites `resources/js/lib/utils.ts` without the starter kit's `toUrl`: put the template's version back. Delete `form.tsx`, `native-select.tsx` and the extra `resources/js/hooks/use-mobile.ts` it writes (the starter kit's is `use-mobile.tsx`).
        - Run `composer screenshots` and check that every page still has the preset's look.
    4. Bring the lock files up to date. Upstream commits neither `composer.lock` nor `package-lock.json`, so start from the template's own. Run `composer update <the packages whose constraints changed> --no-scripts`, then `php artisan package:discover` and `php artisan boost:update`, by the template sync's rule for `composer.lock` (never `-W`, and `--with-dependencies` with the package named when others must move too). Then run `npm install`. Never add `--force` or `--legacy-peer-deps`.
    5. Run `composer check` and `composer check:browser`. Commit the merge with both lock files, and merge into `develop`.
- Take upstream's changes, its UI and app code included. "Ours" is the template and "theirs" is upstream. Resolve conflicts like this:
    - A UI or app file takes upstream's version: `git checkout --theirs -- <file>`, or `git rm -- <file>` when upstream deleted it. These are `components.json`, the files under `resources/`, `app/`, `bootstrap/`, `routes/`, `database/` and `config/` (other than `config/boost.php`), and upstream's tests: `tests/Feature/Auth/`, `tests/Feature/Settings/`, `tests/Feature/DashboardTest.php`, `tests/Feature/ExampleTest.php` and `tests/Unit/ExampleTest.php`. chisel's files among them stay deleted, as the chisel rule below says. Then strip the chisel markers by that rule, and run `composer fix`.
    - `README.md`: ours.
    - `.github/workflows/`: only `check.yml` is the template's. Upstream's `tests.yml` stays deleted, and a workflow upstream adds stays out: the merge has staged it, so remove it with `git rm -f -- <file>`.
    - Template-owned and mixed files: keep the template's tooling, and take upstream's changes to the rest.
    - Versions of tools and dependencies: the newer official one.
    - chisel stays removed: keep its files deleted and `laravel/chisel` out of `composer.json`. Strip any chisel marker the merge brings back by deleting only the comment (`/* @chisel-x */`, `/* @end-chisel-x */`, `{/* ... */}` in JSX, `<!-- ... -->`, `{{-- ... --}}`) and keeping all the code around and between the markers. Delete a whole line only when the marker is all that is on it. When code shares the line, delete just the comment and the space beside it. For example `} /* @chisel-passkeys */ & ManagePasskeysProps /* @end-chisel-passkeys */ /* @chisel-2fa */ &` followed by `ManageTwoFactorProps; /* @end-chisel-2fa */` becomes `} & ManagePasskeysProps &` followed by `ManageTwoFactorProps;`.
    - Everything else: keep the changes of both sides.
