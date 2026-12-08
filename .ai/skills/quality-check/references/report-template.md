# Report template

What the subagents return, how the report is laid out, and the format of the
"not a problem" list. `SKILL.md` says when each part is used.

**The examples hold no real values.** Every example in this file (result
lines, finding records, report blocks and the "not a problem" table) shows
only the shape, with `<…>` placeholders for every path, number, date and
commit; an id such as `Q07-1` only shows the form ids take. Every value in a
real result or report comes from this repository and from output printed
during this run, never from an example here.

## Subagent result format

Each category subagent returns one result, in English (the main agent writes
the report in the user's language). It has three parts.

1. **Items.** One line for every item of its category, in order, none left out:

    ```text
    - Q01: problem (Q01-1, Q01-2)
    - Q02: clear. Evidence: <what was run or read, and what it showed>.
    - Q21: not checked. Reason: <the tool's error, quoted>.
    - Q25: problem (Q25-1). The npm part was not checked. Reason: <why>.
    ```

    - `problem` names the findings it raised.
    - `clear` gives the evidence: what was run or read, and what it showed.
    - `not checked` gives the reason, quoting the error when a tool failed.
    - When only part of an item was checked (for example its npm part, or
      its TypeScript part), the status covers the parts that were checked,
      and the line names each part that was not, with the reason. When no
      part was checked, the item is `not checked`.

2. **Findings.** One record per finding:

    ```text
    - id: Q07-1
      item: Q07 Hotspots
      location: <path>:1
      evidence: <commits> commits since <window start>, <lines> lines now (medians <m> commits, <n> lines); rank <r> of 10.
      confidence: possible
    ```

    | Field        | What it holds                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
    | ------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
    | `id`         | `Qnn-k`: the item, then a number counting from 1 within that item. Ids are unique only within one report.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                 |
    | `item`       | The item id and its name. The heading in `checklist.md` gives the name in English; the report gives it in the user's language.                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
    | `location`   | `path:line`, or `path:first-last`, from the repository root. A finding about a whole file uses line 1. A finding about a dependency (Q23–Q27, a vulnerable package under Q30) uses the line that declares it: `composer.json:NN` or `package.json:NN` for a direct dependency, the lock file's line for a package only installed through another (`composer.lock:NN`, `package-lock.json:NN`). A finding about a setting uses its line in the file that sets it. A finding about the whole project uses `.`. A real path lets dedupe match findings and lets the dismissal check run `git log -- <path>`. |
    | `evidence`   | The tool, its version and arguments, and an excerpt of its output; or a code fact with the lines that show it. Enough for the fixing AI to check it again.                                                                                                                                                                                                                                                                                                                                                                                                                                                |
    | `confidence` | `verified` (the evidence shows it for certain, or the code was read and confirms it) or `possible` (likely, not shown). The item's **Report** says which applies. Subagents return these English words; the report writes the value in the user's language (in Chinese: 已核实, 可能).                                                                                                                                                                                                                                                                                                                    |

3. **Skipped.** The dismissed entries the main agent passed that matched
   something this run found, one line each (`<item> <path>`), or
   "none".

## The report

Written to `docs/quality-checks/YYYY-MM-DD.md` (`-2`, `-3`… for a second or
third check on the same day). Text in `<…>` is replaced; the notes in `[…]`
are instructions, not text for the report.

**Language.** Everything is in the language of the person who asked for the
check, headings and status words included. Only item ids (`Q07`), finding
ids (`Q07-1`) and the field names of a finding (`id`, `item`, `location`,
`evidence`, `confidence`) may stay in English, for the fixing AI. Every value
is in the user's language: the item's name in `item`, the `confidence` value,
each item's status, and the words of each `evidence` and reason. Only what is
quoted (a tool's output, a command, a path, code) stays as it is.

The first half is for the owner, who does not read code: no code, no
commands, no file paths, no English, and every technical word explained the
first time in everyday words ("Plain words" below gives the wording for the
terms that keep coming up). Describe a place by what it is to a user ("the
page where users change their password"), not by its file. Finding ids
(`Q07-1`) may appear, because the owner hands them to the fixing AI. It does
not grade the problems, pick some to fix first, or compare with an earlier
check.

The second half is for the AI that fixes the problems.

```markdown
# <"Quality check", in the user's language> <YYYY-MM-DD>

<One sentence: the overall state of the code at this check, in plain words.>

<When the history window starts later than 365 days ago: one sentence giving
how many days of the project's own history were read, and that "changed most
often" therefore describes recent work, not a long-term pattern.>

## <"Problems found, by category", in the user's language>

<One sentence saying that each problem ends with its number, and that handing
the number to the AI is enough for it to find the details.>

### <"1. Basic hygiene", in the user's language>

<One paragraph on the problems this category found. Each one in plain words:
what is wrong, what happens if it is not fixed, and its number in brackets
(<finding id>). When the category found none, one sentence saying so.>

### <"2. Change history", in the user's language>

### <"3. Architecture", in the user's language>

### <"4. Duplication", in the user's language>

### <"5. Tests", in the user's language>

### <"6. Long-term factors", in the user's language>

[All six, in this order, each with its paragraph.]

## <"Not checked", in the user's language>

- <What could not be checked, in plain words, and why (for example: "the
  database was not running, so the tests could not be run").>

[One line per item that was not checked, or per group of items with the same
reason, and per part of an item that was not checked. One sentence saying
everything was checked when nothing was left out.]

---

## <"For the fixing AI", in the user's language>

- <Before fixing a finding, check its `evidence` again. When it does not hold
  (a false positive), do not change the code: add a row for it to
  `docs/quality-checks/dismissed.md` (format below) and commit that row with
  the fix branch. The next check skips it until its file changes.>
- <The ids (`Q07-1`) are unique only within this report.>

[Copy the "not a problem" table format from the end of this template here.]

## <"Findings", in the user's language>

### <"1. Basic hygiene", in the user's language>

#### Q01-1 <short title>

- `id`: Q01-1
- `item`: Q01 <the item's name, in the user's language>
- `location`: `<path>:<line>`
- `evidence`: <tool, version, arguments and output excerpt, or a code fact>
- `confidence`: <"verified" or "possible", in the user's language>

[Every finding of the category, in item order. A finding several items raised
at the same place is one block: `item` lists every item, and `evidence` keeps
each item's part. One sentence saying there is none when the category has no
finding. Then the same for categories 2 to 6, in order.]

## <"Items", in the user's language>

- Q01 <the item's name, in the user's language>: <problem (Q01-1, …) |
  clear, with the evidence | not checked, with the reason; the status word
  in the user's language>. [When only part of the item was checked:
  which part was not, and why.]
- Q02 <the item's name>: …

[All 34 items, Q01 to Q34, one line each, in order, none left out. Q09 gives
its ratio as a reference number and says that its evidence is industry
practice only; Q29 says that its evidence is weak and it only orders what to
review first.]

## <"Run details", in the user's language>

- <Checked: `develop` at `<full commit sha>`, on <YYYY-MM-DD>.>
- <Last report date: <YYYY-MM-DD>, or "none: first check".>
- <History base: `template/main` at `<short sha>` in a project;
  `upstream/main` at `<short sha>` in the template repository, or "none" when
  it has not been fetched there.>
- <History window: from <YYYY-MM-DD> (the later of 365 days ago and the
  project's first commit of its own).>
- <Dismissed entries: <n> skipped, <m> re-checked because their file changed
  after the dismissal.>
- <In a project: the template's configuration was left out of every check
  (<n> paths from `.ai/guidelines/project.md`), except the dependencies
  `composer.json` and `package.json` declare.>
- <Tools: each one-off tool with its exact version, and how it ran.>
```

## Plain words

The owner's half never uses these terms bare. Use the plain wording instead,
or, where the term itself is worth keeping, give its plain meaning in brackets
the first time it appears. "Meaning" is the plain meaning for a report in any
language; the last column is the wording for a report in Chinese.

| Term                                  | Meaning                                                                              | In Chinese                                         |
| ------------------------------------- | ------------------------------------------------------------------------------------ | -------------------------------------------------- |
| dependency, package, library          | a ready-made software part the project takes from others instead of writing it       | 现成部件（别人写好、项目直接拿来用的软件）         |
| framework                             | the large ready-made base the whole website is built on                              | 网站的基础框架（整个网站搭在它上面）               |
| runtime, language tool (PHP, Node.js) | the program that runs the website's code (PHP), or that builds its pages (Node.js)   | 运行网站代码的程序、构建网页的程序                 |
| major version                         | a big new edition of a part, which usually needs changes to the project to adopt     | 大版本（要改项目才能换上的新一代）                 |
| controller                            | the code that receives a request from a page and decides what to do with it          | 接到网页请求、决定怎么处理的那部分代码             |
| service, action                       | code that does one piece of business work for other code                             | 专门做某件业务工作的代码                           |
| model                                 | the code that stands for one kind of record in the database (a user, an invoice)     | 代表数据库里某一种记录（用户、发票）的代码         |
| component                             | one reusable part of a page (a button, a form, a menu)                               | 页面上可以反复使用的一块（按钮、表单、菜单）       |
| export, unused export                 | a part of a file offered for other files to use; unused: offered, but used by nobody | 准备给别的文件用的部分；没人用的：准备了却没人用   |
| dead code                             | code that nothing runs any more                                                      | 不再被用到的代码                                   |
| coupling, dependency between files    | one file needs another to work, so changing one can break the other                  | 文件之间互相要用对方                               |
| cycle, circular dependency            | two or more parts each need the other, so neither can be changed on its own          | 互相牵扯（两部分各自要用对方，改一个必须顾另一个） |
| hotspot                               | a file that is both large and changed often, where mistakes are most likely          | 又大又常改的文件                                   |
| complexity                            | how many branches and conditions a piece of code holds at once                       | 代码里分支和条件的多少                             |
| test                                  | a small program that checks automatically that the code still does what it should    | 自动检查代码是否按预期工作的小程序                 |
| browser test                          | a test that opens the website in a browser and clicks through it like a user         | 像用户一样打开网站、点击操作的自动检查             |
| flaky test                            | a test that sometimes passes and sometimes fails with no change to the code          | 时过时不过的自动检查                               |
| CI                                    | the checks that run automatically every time code is sent in                         | 每次提交代码后自动运行的检查                       |
| commit                                | one saved change in the code's history                                               | 一次保存进代码历史的改动                           |
| lock file                             | the list that pins exactly which version of each ready-made part is installed        | 记下每个现成部件具体版本的清单                     |
| migration                             | a recorded step that changes the database's structure (its tables and columns)       | 修改数据库结构（表和字段）的一步记录               |
| database constraint, foreign key      | a rule the database itself enforces, such as "this record must point to a real one"  | 数据库自己把关的规则                               |
| validation                            | checking what a user entered before it is saved                                      | 保存前检查用户填写的内容                           |
| query, N+1 query                      | a request for data from the database; N+1: asking once per record instead of once    | 向数据库取数据；逐条去取而不是一次取完             |
| vulnerability, security advisory      | a known weakness someone could use to break in or steal data                         | 已知的安全漏洞                                     |
| session, cookie                       | the small piece of data the browser keeps so the user stays signed in                | 浏览器里记住登录状态的那一小段数据                 |
| server-side rendering (SSR)           | the server builds the page before sending it, so it shows sooner                     | 服务器先把页面做好再发给浏览器                     |

## The "not a problem" list

`docs/quality-checks/dismissed.md` belongs to the project and is committed with
the fixes. The fixing AI writes it; the check only reads it. It is one Markdown
table with the columns `Item | Location | Why not a problem | Date | Commit`:

```markdown
# Not a problem

| Item  | Location | Why not a problem                       | Date         | Commit      |
| ----- | -------- | --------------------------------------- | ------------ | ----------- |
| <Qnn> | <path>   | <one sentence a later reader can check> | <YYYY-MM-DD> | <short sha> |
```

- **Item:** the check item, `Qnn` (not the finding's id, which changes from
  report to report).
- **Location:** the finding's path, or `.` for a finding about the whole
  project. A line number may follow (`<path>:<line>`); matching uses the path only.
- **Why not a problem:** one sentence a later reader can check.
- **Date:** the day it was judged, `YYYY-MM-DD`.
- **Commit:** the last commit that changed the file when it was judged
  (`git log -1 --format=%h -- <path>`, after committing any change to the
  file; `git rev-parse --short HEAD` for `.`). When a commit after it changes
  the file, the next check looks at the finding again.
