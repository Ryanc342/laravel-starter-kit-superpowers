---
name: business-refactor
description: Points out business-rule problems with Invariant, Domain Model and Accidental Complexity Analysis — violated or scattered invariants, homonyms and duplicate concepts, detours and special-case accretion, unused rules — without proposing fixes. Use before designing or fixing anything that adds or changes a business rule, fixes and review rounds included, for the rules that change touches. Also use when the user asks for a business refactor (业务重构) of the whole project; never run the whole-project mode inside another task.
---

# Business refactor

Business rules arrive in batches. Each batch is right on its own, yet together they produce **feature interaction** defects (features correct alone, wrong combined) and **accidental complexity** (complexity the business does not need, left by earlier designs). The usual response, an exception patched onto the old rule, makes the next batch harder still.

This skill finds those problems in the **domain model**: the concepts, their relations, the rules they obey and the flows between them, as the requirements (specs, the current request) and the code hold them. It does **detection only**. It never proposes a fix, grades problems, compares with an earlier list or changes code. Remediation, refactoring toward deeper insight, belongs to the normal workflow.

## The method

Run the three analyses in `references/analyses.md`:

- **Invariant Analysis:** what must always hold, and whether it is violated or scattered.
- **Domain Model Analysis:** homonyms, duplicate concepts, wrong boundaries, misplaced rules.
- **Accidental Complexity Analysis:** detours, special-case accretion, shotgun surgery, dead rules.

Essential complexity, which the business itself needs, is never a problem.

Each problem states:

- the analysis that found it;
- the requirements, concepts and rules involved, in plain words;
- one concrete example with named people and numbers;
- evidence: the requirement's source, code locations and the commits that built or patched it.

Report a duplicate concept only with an example showing the two are the same thing in business terms; without one, do not report it. For a violated or scattered invariant and for a detour, say that the old rule itself needs redesign, not another exception.

## Everyday mode

Use it before designing or fixing anything that adds or changes a business rule, fixes and review rounds included.

1. Scope: the concepts and rules the change touches. A rule is touched when it has the same name or purpose, or when the same data or flow reaches it. Read their requirements and code, and the change itself.
2. Run the three analyses yourself over that scope, with the new change included as a requirement.
3. Hand the problem list back to the flow that called you (brainstorming, or the fix), in the user's language. That flow designs the remedy, asks the owner about anything that changes what existing customers or data get, and records the list and its outcome in the design doc.

When nothing is found, say so in one line. Never invent a problem to have one.

## Whole-project mode

Run it only when the user asks for a business refactor of the whole project.

### 1. Preconditions

Run `git status --porcelain` and `git rev-parse --abbrev-ref HEAD`. Run only on `develop` with nothing uncommitted. Otherwise stop: tell the user why, in their language, and write nothing. Do not switch branches, stash or clean up for them.

### 2. Template repository or project

The template repository (laravel-superpowers itself) is the one whose `upstream` remote is `laravel/react-starter-kit` (`git remote get-url upstream`). Anything else is a project. In the template repository the list is written but not committed. When `git check-ignore -q docs/business-refactor/x.md` fails there, stop and write nothing: tell the user to add `/docs/business-refactor/` to `.git/info/exclude` and ask again.

### 3. The list's path

`docs/business-refactor/<today>.md`, or the next free `-2`, `-3`… on the same day.

### 4. Areas, then one subagent each

Split the domain model into business areas, such as sales, customers or billing, from the specs in `docs/superpowers/specs/` and the code. An area is a group of concepts that change together. Dispatch one general-purpose subagent per area, all in one message, on a model no stronger than Opus, with this prompt and every `<…>` filled in:

```text
You are the business-refactor subagent for the area <name>: <its concepts,
specs and code paths>. You only read: change nothing in the repository,
do not commit, switch branches or start other agents. You only find
problems: never propose a fix and never grade them.

Repository root: <absolute path>. Read
<root>/.ai/skills/business-refactor/references/analyses.md and run its
three analyses over your area. Follow the area's rules wherever another
area's concepts or code reach them, and note those crossings. Return the
result in English, in the "Subagent result" format of
<root>/.ai/skills/business-refactor/references/list-template.md.
```

### 5. Merge

- `git status --porcelain -uall` must still print nothing. When it does, a subagent broke the read-only rule: do not commit, and tell the user.
- Drop each problem that is essential complexity, a duplicate without its business example, or a fix in disguise.
- Merge problems that are one problem seen from several areas, keeping every area's evidence. Number them `B01`, `B02`….

### 6. Write the list

Write it in the user's language by the layout in `references/list-template.md`. Then format it and check that it is the only change:

```bash
[ -x node_modules/.bin/vp ] && node_modules/.bin/vp fmt <list>; git status --porcelain -uall
```

It shows only the list; in the template repository it may show nothing.

### 7. Commit

In the template repository, skip this step and tell the user the list is left uncommitted on purpose.

In a project, commit only the list, on a short branch merged into `develop`:

```bash
L=<list>; B=chore/business-refactor-<YYYY-MM-DD>
git switch -c "$B" develop && git add -- "$L" && git commit -m "Add the business refactor list $(basename "$L" .md)" && git switch develop && git merge --no-ff --no-edit "$B" && git branch -d "$B"
```

When a command fails, stop, leave things as they are and tell the user what failed. Do not push.

### 8. Reply

The owner reads the reply, not the file. In the user's language and plain words, tell them every problem: what happens, the example, and where. Then give the list's path. In a project, say that `develop` has an unpushed local commit with the list. Fixing starts only when the user asks, through the normal workflow.
