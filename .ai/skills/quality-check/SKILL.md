---
name: quality-check
description: Checks the whole codebase against 34 fixed quality items and writes a dated report, for the owner and for the AI that fixes, under docs/quality-checks. Use only when the user explicitly asks for a quality check of the whole codebase; never as part of another task, a review, a fix or a feature.
---

# Quality check

Checks the whole project on `develop` against the 34 items in `references/checklist.md`, in six categories, and writes one report: a first half the owner can read without knowing code, and a second half the AI that fixes the problems works from. It only finds problems. It fixes nothing, does not say how to fix a problem, does not grade problems, and does not compare with the last report.

Triggering this skill is the request to commit the report: do it (step 8) without asking again. The one exception is the template repository itself (step 2), where the report stays uncommitted.

## Rules for the whole run

- **Read-only.** Apart from the report file, change no file in the repository: no code, configuration, dependency or lock file. Anything a tool needs goes in a temporary directory outside the repository (`mktemp -d`).
- **The checklist decides.** Every item is checked as `references/checklist.md` describes, using judgement and standard tools; its "Rules for every item" apply to all of them.
- **Language.** The report is written in the language of the person who asked for the check, headings included. Only the field names of a finding (`id`, `item`, `location`, `evidence`, `confidence`) and the ids (`Q07`, `Q07-1`) may stay in English. Every value is in the user's language; only what is quoted (a tool's output, a command, a path, code) stays as it is. The subagents return their results in English, and the main agent translates them (step 7). This skill's files are in English.
- Never stop a process by name (`pkill`, `killall`). Never pass `-q` to Composer.

## Files

- `references/checklist.md`: the 34 items (Q01–Q34), each with what it checks, how, and what the report says.
- `references/report-template.md`: the subagent result format, the report's layout, plain words for the owner's half, and the `dismissed.md` format.

## Steps

### 1. Preconditions

Run `git status --porcelain` and `git rev-parse --abbrev-ref HEAD`. Check only `develop` with nothing uncommitted. Otherwise stop: tell the user why, in their language, and write nothing. Do not switch branches, stash or clean up for them.

### 2. Template repository or project

The template repository (laravel-superpowers itself) is the one whose `upstream` remote is `laravel/react-starter-kit` (`git remote get-url upstream`). Anything else is a project.

- **Template repository:** the report is written but not committed, so new projects do not inherit it. When `git check-ignore -q docs/quality-checks/x.md` fails, stop and write nothing: tell the user to add `/docs/quality-checks/` to `.git/info/exclude` and ask again, because an uncommitted report would stop the next check at step 1.
- **Project:** when `.ai/template-files.md` is missing or its "The template owns these paths" list does not name `.ai/skills/quality-check/`, or `git rev-parse --verify template/main` fails, stop and write nothing. Tell the user to sync the template first (the `template-sync` skill) and ask again: without the list the check cannot tell the template's files from the project's, and without `template/main` the history items would count the template's commits as the project's work.

### 3. The last report, the new report's path and the dismissed list

- The last report is the newest `docs/quality-checks/YYYY-MM-DD.md` (or `-2`, `-3`… for a later check on the same day). Only its date is used, by Q08, Q09, Q26 and Q31. With none, this is a **first check**. Nothing reads the last report's content.
- The new report is `docs/quality-checks/<today>.md`, or the next free `-2`, `-3`… on the same day.
- Read `docs/quality-checks/dismissed.md` when it exists (format in `references/report-template.md`). An entry is **skipped** while `git log --format=%H <its commit>..HEAD -- <its path>` prints nothing; once it prints a commit (or the commit is bad), the file changed since the dismissal and the entry is **re-checked** like any finding. Keep both counts for the report.

### 4. Six subagents, in parallel

Dispatch one general-purpose subagent per category of `references/checklist.md`, all six in one message so they run at the same time, with no worktree. Use this prompt, with every `<…>` filled in:

```text
You are the quality-check subagent for category <n>, <name> (<Qxx–Qyy>).
You only read and measure: change nothing in the repository, do not commit,
switch branches, stash or install anything into the project, and do not
start other agents. You only find problems: do not say how to fix them and
do not grade them.

Repository root: <absolute path>. This is <the template repository | a
project>. The last report's date is <YYYY-MM-DD | none: this is a first
check>. Today is <YYYY-MM-DD>.

Read <root>/.ai/skills/quality-check/references/checklist.md: its "Rules
for every item", the introduction of your category, and each of your items.
Check every item as it says, using your judgement and standard tools. Put
any file you need in a temporary directory outside the repository.

Dismissed entries to skip (do not report them; list any you matched under
"Skipped"): <item and path per line, or "none">.

Pest runs share the test database and queue on its lock: give each Pest
command the longest timeout your shell tool allows. Never stop a process by
name. When a tool fails or the network cannot be reached, mark that part not
checked with the error.

Every item of your category gets a line: problem, clear with evidence, or
not checked with the reason. Return the result in English, in the format of
"Subagent result format" in
<root>/.ai/skills/quality-check/references/report-template.md.
```

Expect the tests and long-term subagents to finish last: their Pest runs (Q21, Q33) queue on the test database's lock. That is not a hang: wait for them, and run no tests yourself meanwhile.

### 5. Check the results and drop what does not count

- Every one of Q01–Q34 except Q29 must have a line. When one is missing, ask that subagent for it or check the item yourself; when neither is possible, mark it not checked with the reason.
- `git status --porcelain -uall` must still print nothing. When it does, a subagent broke the read-only rule: do not commit those changes, list them in "Run details", and tell the user.
- Drop every finding that matches a skipped dismissed entry (same item, same path; the line may have moved).
- In a project, drop every finding located in the template's configuration (checklist, "Rules for every item"), except the dependency findings that rule keeps. An item left with no finding becomes `clear`, with what was checked.

### 6. Dedupe, then Q29

1. **Dedupe.** When several items raised findings at the same location (the same file and overlapping lines, or the same package), make them one: keep the id of the lowest-numbered item, list every item in `item`, and keep each item's evidence. The usual overlaps: a vulnerable package under Q30 and Q23 or Q24; a column's value list under Q34 and Q17; Q01 and Q03 for the same file. Then number each item's findings from 1, so the ids are final.
2. **Q29.** Apply `### Q29` of `references/checklist.md` yourself, now that the Q01–Q05 and Q30 findings are back and deduped.

### 7. Write the report

Write the new report by the layout in `references/report-template.md`, in the user's language, with all 34 items in the items list.

- Translate every value the subagents returned in English: item names, statuses, `confidence` values, and the words of every `evidence` and reason.
- When the history window starts later than 365 days ago, the owner's half says so in one plain sentence: how many days of the project's own history there are, and that "changed most often" therefore describes recent work.
- Reread the owner's half against "Plain words" in `references/report-template.md`, and explain any other technical word the same way.

Then format it, so that `composer check` stays green, and check that the report is the only change:

```bash
[ -x node_modules/.bin/vp ] && node_modules/.bin/vp fmt <new report>; git status --porcelain -uall
```

It lists only the report; in the template repository it may list nothing, because `.git/info/exclude` hides `docs/quality-checks/` there.

### 8. Commit

In the template repository, skip this step: leave the report uncommitted and tell the user so.

In a project, commit only the report, on a short branch merged into `develop`:

```bash
R=<new report>; B=chore/quality-check-<YYYY-MM-DD>
git switch -c "$B" develop && git add -- "$R" && git commit -m "Add the quality check report $(basename "$R" .md)" && git switch develop && git merge --no-ff --no-edit "$B" && git branch -d "$B"
```

When a command fails (for example, the branch already exists), stop, leave things as they are and tell the user what failed. Do not push.

### 9. Reply

Reply in the user's language with the report's path and a three-line summary: the overall state in one sentence, how many problems each category has, and how many items were not checked. In a project, also say that `develop` now has a local commit with the report that has not been pushed: pushing is the user's call. In the template repository, say that the report is left uncommitted on purpose. Remove any temporary directories the run created.
