# List layout

## Subagent result

Each whole-project subagent returns, in English:

```text
Area: <name>
Scope read: <specs and code paths>
Problems:
- analysis: <Invariant | Domain Model | Accidental Complexity> / <kind, e.g. scattered invariant, homonym, special-case accretion>
  involved: <requirements, concepts and rules, in plain words>
  example: <named people, dates, amounts, and what happens>
  evidence: <requirement source; path:line; commit hashes>
  crosses: <other areas whose concepts are involved, or none>
None found: <say so when the area has no problem>
```

## The list

Written in the user's language. Field names may stay in English; every value is in the user's language, except quoted paths, code and commit hashes.

```markdown
# <"Business refactor list" in the user's language> <YYYY-MM-DD>

- Mode: whole project
- Areas: <each area with the concepts it covered>
- Problems: <count>

## B01 <one-line title in plain words>

- analysis: <analysis / kind>
- involved: <requirements, concepts and rules>
- example: <the concrete example>
- evidence: <requirement source; path:line; commits>
- note: <for a violated or scattered invariant or a detour: the old rule itself needs redesign, not another exception; otherwise omit>
```

No fix, no severity, no comparison with an earlier list.
