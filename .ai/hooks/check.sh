#!/usr/bin/env bash
# Claude Code's PostToolUse and Stop hook (.claude/settings.json). PostToolUse
# notes which of the project's worktrees an edited file is in. Stop checks
# those worktrees and the cwd's one when their uncommitted changes differ from
# the last that passed: Vite+ formats and checks them when all are Markdown,
# `composer check` runs otherwise. A failure goes back to the agent with
# `decision: "block"`, unless it is already continuing because of a Stop hook
# (`stop_hook_active`); then, or when another test run holds the test
# database, the user is told to run composer check, and nothing passed. The
# checks stay in the hook's process group, which Claude Code ends, with
# everything in it, when the hook reaches its timeout.
unset CDPATH

# One field of the input per line: the event, the session id, the cwd, "1"
# when stop_hook_active is true, and the edited file. PHP runs without any
# php.ini and sends its errors to stderr, so no startup warning gets in.
fields=$(php -n -d display_errors=stderr -r '
    $input = json_decode(stream_get_contents(STDIN), true);
    $input = is_array($input) ? $input : [];
    $tool = is_array($input["tool_input"] ?? null) ? $input["tool_input"] : [];
    $line = fn ($value) => (is_string($value) ? str_replace(["\n", "\r", "\0"], "", $value) : "")."\n";
    echo $line($input["hook_event_name"] ?? ""), $line($input["session_id"] ?? ""), $line($input["cwd"] ?? ""),
        $line(($input["stop_hook_active"] ?? false) === true ? "1" : ""),
        $line($tool["file_path"] ?? $tool["notebook_path"] ?? "");
' 2>/dev/null)

{
    IFS= read -r event; IFS= read -r session_id; IFS= read -r cwd
    IFS= read -r stop_hook_active; IFS= read -r file_path
} <<< "$fields"

# The session id names a directory, so only a plain name is one.
case $session_id in
    *[!A-Za-z0-9._-]* | .*) session_id= ;;
esac

common_dir() {
    (cd "$1" 2>/dev/null && cd "$(git rev-parse --git-common-dir 2>/dev/null)" 2>/dev/null && pwd -P)
}

project=${CLAUDE_PROJECT_DIR:-$PWD}
project_common_dir=$(common_dir "$project") || exit 0
records=${TMPDIR:-/tmp}/claude-check-hook
record=$records/$session_id/worktrees

# The physical path of the project's worktree that absolute path $1 is in,
# or nothing when it is in none.
worktree_of() {
    local dir=$1 top

    while [ -n "$dir" ] && [ ! -d "$dir" ]; do dir=${dir%/*}; done
    top=$(git -C "${dir:-/}" rev-parse --show-toplevel 2>/dev/null) || return 0
    [ "$(common_dir "$top")" != "$project_common_dir" ] || (cd "$top" && pwd -P)
}

if [ "$event" = PostToolUse ]; then
    case $file_path in /*) ;; *) exit 0 ;; esac
    worktree=$(worktree_of "$file_path")

    if [ -n "$session_id" ] && [ -n "$worktree" ] && mkdir -p "${record%/*}"; then
        grep -qxF "$worktree" "$record" 2>/dev/null || printf '%s\n' "$worktree" >> "$record"; touch "${record%/*}"
    fi

    exit 0
fi

[ "$event" = Stop ] || exit 0
find "$records" -mindepth 1 -maxdepth 1 -type d -mtime +7 -exec rm -rf {} + 2>/dev/null

# The SHA-1 of what worktree $1 has uncommitted: its status, its diff from
# HEAD and the contents of its untracked files.
fingerprint() {
    {
        git -C "$1" --no-optional-locks status --porcelain=v1 -uall
        git -C "$1" --no-optional-locks diff HEAD --binary
        git -C "$1" ls-files --others --exclude-standard -z | (cd "$1" && xargs -0 cat 2>/dev/null)
    } | if command -v shasum >/dev/null 2>&1; then shasum; else sha1sum; fi | cut -d' ' -f1
}

# Path $1 of worktree $2: Markdown that is still there goes into $markdown,
# and anything but Markdown clears $only_markdown.
classify() {
    case $1 in
        *.md) [ ! -f "$2/$1" ] || markdown+=("$1") ;;
        *) only_markdown= ;;
    esac
}

failures= busy= no_vp=

# Checks worktree $1, unless it has no uncommitted changes or they passed.
check() {
    local worktree=$1 pass entry output result=0 only_markdown=1 vp=$1/node_modules/.bin/vp
    markdown=()
    pass="$(git -C "$worktree" rev-parse --absolute-git-dir)/claude-check-pass"

    if [ -z "$(git -C "$worktree" --no-optional-locks status --porcelain -uall)" ] ||
        [ "$(cat "$pass" 2>/dev/null)" = "$(fingerprint "$worktree")" ]; then
        return
    fi

    while IFS= read -r -d '' entry; do
        classify "${entry:3}" "$worktree"

        # A rename or a copy is followed by the path it came from.
        case ${entry:0:2} in
            *R* | *C*) IFS= read -r -d '' entry && classify "$entry" "$worktree" ;;
        esac
    done < <(git -C "$worktree" --no-optional-locks status --porcelain=v1 -uall -z)

    if [ -z "$only_markdown" ]; then
        output=$(cd "$worktree" && TEST_DATABASE_LOCK_WAIT=0 composer check 2>&1 < /dev/null) || result=$?
    elif [ ${#markdown[@]} -gt 0 ]; then
        # Vite+ runs only from the worktree: npx would fetch an unrelated `vp`.
        # Oxfmt may ignore the files (CLAUDE.md, skills): that is no error.
        [ -x "$vp" ] || { no_vp+=" $worktree"; return; }
        set -- --no-error-on-unmatched-pattern "${markdown[@]}"
        output=$(cd "$worktree" && "$vp" fmt "$@" 2>&1 < /dev/null && "$vp" check "$@" 2>&1 < /dev/null) || result=$?
    fi

    if [ "$result" -eq 0 ]; then
        fingerprint "$worktree" > "$pass"
    elif printf '%s\n' "$output" | grep -qE '^Another test run (is using|kept) the '; then
        busy=1
    else
        failures+=$'\n'"--- $worktree ---"$'\n'"$(printf '%s\n' "$output" | tail -n 80)"$'\n'
    fi
}

while IFS= read -r worktree; do
    [ -z "$worktree" ] || [ ! -d "$worktree" ] || check "$worktree"
done < <({ worktree_of "${cwd:-$project}"; [ -z "$session_id" ] || cat "$record" 2>/dev/null; } | awk '!seen[$0]++')

# Prints a JSON object of the keys and string values $1, $2, $3...
json() {
    php -n -r 'echo json_encode(array_column(array_chunk(array_slice($argv, 1), 2), 1, 0),
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";' -- "$@"
}

if [ -n "$failures" ] && [ -z "$stop_hook_active" ]; then
    json decision block reason "The check failed. Fix the problems below, then run composer check again.$failures"
    exit 0
fi

message=
[ -z "$failures" ] || message="The check is still failing after the agent was asked to fix it once. Run composer check to see what is left."
[ -z "$busy" ] || message="${message:+$message }Another test run is using the test database, so composer check did not run. Run composer check once it finishes."
[ -z "$no_vp" ] || message="${message:+$message }Markdown was not checked: node_modules/.bin/vp is missing in$no_vp. Run npm install, then composer check."
[ -z "$message" ] || json systemMessage "$message"
exit 0
