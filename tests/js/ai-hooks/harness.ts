import { execFile, spawn } from 'node:child_process';
import {
    chmodSync,
    existsSync,
    mkdirSync,
    mkdtempSync,
    readFileSync,
    realpathSync,
    rmSync,
    writeFileSync,
} from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { promisify } from 'node:util';

const hookScript = resolve(__dirname, '../../../.ai/hooks/check.sh');

const temporaryDirectories: string[] = [];

/**
 * The TMPDIR of every hook run of a test, where the hook keeps its session
 * records: one per test, so that tests do not share records.
 */
let hookTemporaryDirectory: string | undefined;

/** The files the composer stubs write the pids of their background sleeps to. */
const childPidFiles: string[] = [];

/**
 * The environment of the git commands and of the hook: the test run's own,
 * without the variables of an outer git command, an outer agent session, an
 * outer run of the hook (whose `composer check` runs these tests) or an outer
 * run of the stubs, and with no global or system git config, so that the
 * user's settings cannot change what the tests see.
 */
const isolatedEnvironment = (): NodeJS.ProcessEnv => {
    const environment: NodeJS.ProcessEnv = {};

    for (const [key, value] of Object.entries(process.env)) {
        if (
            !/^(GIT_|CLAUDE_|STUB_)/.test(key) &&
            key !== 'TEST_DATABASE_LOCK_WAIT'
        ) {
            environment[key] = value;
        }
    }

    return {
        ...environment,
        GIT_CONFIG_GLOBAL: '/dev/null',
        GIT_CONFIG_NOSYSTEM: '1',
    };
};

/** A new empty directory, removed by cleanUp(). */
export const temporaryDirectory = (prefix: string): string => {
    const directory = realpathSync(mkdtempSync(join(tmpdir(), prefix)));
    temporaryDirectories.push(directory);

    return directory;
};

/** The pids written, one per line, to the file at `path`, if it exists. */
const pidsIn = (path: string): number[] =>
    existsSync(path)
        ? readFileSync(path, 'utf8').split('\n').filter(Boolean).map(Number)
        : [];

/** Whether a process with the given pid is still there. */
export const isAlive = (pid: number): boolean => {
    try {
        process.kill(pid, 0);

        return true;
    } catch {
        return false;
    }
};

/**
 * Kills every background sleep a composer stub started that is still there,
 * and removes every directory the harness created. Call it after each test.
 */
export const cleanUp = () => {
    for (const pid of childPidFiles.flatMap(pidsIn)) {
        try {
            process.kill(pid, 'SIGKILL');
        } catch {
            // Already gone.
        }
    }

    childPidFiles.length = 0;

    for (const directory of temporaryDirectories) {
        rmSync(directory, { force: true, recursive: true });
    }

    temporaryDirectories.length = 0;
    hookTemporaryDirectory = undefined;
};

/** Runs git in the given directory and resolves with what it printed. */
export const git = async (cwd: string, ...args: string[]) => {
    const { stdout } = await promisify(execFile)('git', args, {
        cwd,
        env: isolatedEnvironment(),
    });

    return stdout;
};

/**
 * The start of every stub: it appends the stub's working directory, its name
 * and its arguments, separated by tabs, as one line to $STUB_CALLS.
 */
const recordCall = String.raw`#!/usr/bin/env bash
{
    printf '%s\t%s' "$(pwd -P)" "$(basename "$0")"

    for argument in "$@"; do
        printf '\t%s' "$argument"
    done

    printf '\n'
} >> "$STUB_CALLS"
`;

/**
 * The stubs on the PATH of the hook. After recording its call, the composer
 * stub records the TEST_DATABASE_LOCK_WAIT it was given, if any, as a line
 * "env<tab>TEST_DATABASE_LOCK_WAIT<tab><value>". It then starts a background
 * sleep of $STUB_COMPOSER_CHILD_SLEEP seconds, when that is set, and appends
 * its pid to $STUB_CHILD_PIDS; prints $STUB_COMPOSER_OUTPUT; sleeps for
 * $STUB_COMPOSER_SLEEP seconds; and exits with $STUB_COMPOSER_EXIT (0 when
 * unset). The npx stub, which the hook must never call, exits with 0.
 */
const stubs = {
    composer:
        recordCall +
        String.raw`
if [ -n "$TEST_DATABASE_LOCK_WAIT" ]; then
    printf 'env\tTEST_DATABASE_LOCK_WAIT\t%s\n' "$TEST_DATABASE_LOCK_WAIT" >> "$STUB_CALLS"
fi

if [ -n "$STUB_COMPOSER_CHILD_SLEEP" ]; then
    sleep "$STUB_COMPOSER_CHILD_SLEEP" &
    printf '%s\n' "$!" >> "$STUB_CHILD_PIDS"
fi

if [ -n "$STUB_COMPOSER_OUTPUT" ]; then
    printf '%s\n' "$STUB_COMPOSER_OUTPUT"
fi

if [ -n "$STUB_COMPOSER_SLEEP" ]; then
    sleep "$STUB_COMPOSER_SLEEP"
fi

exit $((STUB_COMPOSER_EXIT))
`,
    npx: recordCall,
};

/**
 * Puts a stub for the vite-plus binary where npm would install it:
 * node_modules/.bin/vp. It records its call and exits with 0, except that,
 * like Oxfmt, it exits with 2 when every file it is given is one it ignores,
 * listed in $STUB_VP_IGNORED, unless --no-error-on-unmatched-pattern is set.
 */
const vitePlusStub =
    recordCall +
    String.raw`
matched=
for argument in "${'$'}{@:2}"; do
    case $argument in
        --no-error-on-unmatched-pattern) exit 0 ;;
        -*) ;;
        *) case " $STUB_VP_IGNORED " in *" $argument "*) ;; *) matched=1 ;; esac ;;
    esac
done

if [ -z "$matched" ]; then
    echo 'Expected at least one target file'
    exit 2
fi
`;

const installVitePlus = (directory: string) => {
    mkdirSync(join(directory, 'node_modules', '.bin'), { recursive: true });
    writeFileSync(join(directory, 'node_modules', '.bin', 'vp'), vitePlusStub);
    chmodSync(join(directory, 'node_modules', '.bin', 'vp'), 0o755);
};

/**
 * Creates a git repository with one commit (README.md, and a .gitignore that
 * ignores .worktrees/ and node_modules/ as the project's does) and the
 * vite-plus stub. A worktree added with addWorktree() gets the stub too. The
 * paths are physical ones, so they compare equal to the working directory
 * the stubs record.
 */
export const makeRepo = async (): Promise<{
    dir: string;
    addWorktree: (name: string) => Promise<string>;
}> => {
    const dir = temporaryDirectory('check-hook-repo-');

    await git(dir, 'init', '-q', '-b', 'main');
    await git(dir, 'config', 'user.email', 'test@example.com');
    await git(dir, 'config', 'user.name', 'Test');
    writeFileSync(join(dir, 'README.md'), '# Test\n');
    writeFileSync(join(dir, '.gitignore'), '/.worktrees/\nnode_modules/\n');
    await git(dir, 'add', 'README.md', '.gitignore');
    await git(dir, 'commit', '-q', '-m', 'Start');
    installVitePlus(dir);

    return {
        dir,
        addWorktree: async (name: string) => {
            const worktree = join(dir, '.worktrees', name);
            await git(dir, 'worktree', 'add', '-q', worktree);
            installVitePlus(worktree);

            return worktree;
        },
    };
};

/**
 * Runs .ai/hooks/check.sh with the given input on stdin, from projectDir and
 * with CLAUDE_PROJECT_DIR set to it, and with the composer and npx stubs
 * first on the PATH. Like Claude Code, it starts the hook in a process group
 * of its own. With `killGroupWhenComposerRuns`, it sends that group a TERM
 * as soon as the composer stub has started its background sleep, as Claude
 * Code does at a hook's timeout. `calls` lists each call of a stub as "<cwd> <command>
 * <arguments>", and `env` the TEST_DATABASE_LOCK_WAIT composer was given.
 * `childPids` are the pids of the background sleeps the composer stub
 * started.
 */
export const runHook = async (
    input: object | string,
    opts: {
        projectDir: string;
        env?: Record<string, string>;
        killGroupWhenComposerRuns?: boolean;
    },
): Promise<{
    code: number | null;
    stdout: string;
    stderr: string;
    calls: string[];
    lockWaits: string[];
    childPids: number[];
}> => {
    hookTemporaryDirectory ??= temporaryDirectory('check-hook-tmp-');
    const directory = temporaryDirectory('check-hook-stubs-');
    const callsFile = join(directory, 'calls');
    const childPidsFile = join(directory, 'child-pids');
    childPidFiles.push(childPidsFile);
    mkdirSync(join(directory, 'bin'));

    for (const [name, script] of Object.entries(stubs)) {
        writeFileSync(join(directory, 'bin', name), script);
        chmodSync(join(directory, 'bin', name), 0o755);
    }

    const hook = spawn('bash', [hookScript], {
        cwd: opts.projectDir,
        detached: true,
        env: {
            ...isolatedEnvironment(),
            PATH: `${join(directory, 'bin')}:${process.env.PATH}`,
            TMPDIR: hookTemporaryDirectory,
            CLAUDE_PROJECT_DIR: opts.projectDir,
            STUB_CALLS: callsFile,
            STUB_CHILD_PIDS: childPidsFile,
            ...opts.env,
        },
    });

    let stdout = '';
    let stderr = '';
    hook.stdout.on('data', (chunk: Buffer) => (stdout += chunk.toString()));
    hook.stderr.on('data', (chunk: Buffer) => (stderr += chunk.toString()));
    hook.stdin.end(typeof input === 'string' ? input : JSON.stringify(input));

    const callLines = () =>
        existsSync(callsFile)
            ? readFileSync(callsFile, 'utf8').split('\n').filter(Boolean)
            : [];

    const killer = opts.killGroupWhenComposerRuns
        ? setInterval(() => {
              if (pidsIn(childPidsFile).length > 0) {
                  clearInterval(killer);
                  process.kill(-hook.pid!, 'SIGTERM');
              }
          }, 50)
        : undefined;

    const code = await new Promise<number | null>((done) =>
        hook.once('close', (exitCode) => done(exitCode)),
    );

    clearInterval(killer);

    const calls: string[] = [];
    const lockWaits: string[] = [];

    for (const line of callLines()) {
        const fields = line.split('\t');

        // A path is absolute, so a first field "env" is an environment
        // variable of the call recorded just before.
        if (fields[0] === 'env') {
            lockWaits.push(fields[2]);
        } else {
            calls.push(fields.join(' '));
        }
    }

    return {
        code,
        stdout,
        stderr,
        calls,
        lockWaits,
        childPids: pidsIn(childPidsFile),
    };
};
