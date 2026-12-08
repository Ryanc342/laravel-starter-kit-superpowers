// @vitest-environment node
import { mkdirSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { afterEach, describe, expect, it } from 'vite-plus/test';
import { cleanUp, git, isAlive, makeRepo, runHook } from './harness';

const sessionId = 'session-1';

const stop = (
    dir: string,
    options: {
        cwd?: string;
        stopHookActive?: boolean;
        env?: Record<string, string>;
        killGroupWhenComposerRuns?: boolean;
    } = {},
) =>
    runHook(
        {
            hook_event_name: 'Stop',
            session_id: sessionId,
            cwd: options.cwd ?? dir,
            stop_hook_active: options.stopHookActive ?? false,
        },
        {
            projectDir: dir,
            env: options.env,
            killGroupWhenComposerRuns: options.killGroupWhenComposerRuns,
        },
    );

const edited = (dir: string, filePath: string) =>
    runHook(
        {
            hook_event_name: 'PostToolUse',
            session_id: sessionId,
            cwd: dir,
            tool_name: 'Edit',
            tool_input: { file_path: filePath },
        },
        { projectDir: dir },
    );

const write = (path: string, contents = 'changed\n') => {
    mkdirSync(dirname(path), { recursive: true });
    writeFileSync(path, contents);
};

const composerChecks = (calls: string[]) =>
    calls.filter((call) => call.endsWith(' composer check'));

const failing = { STUB_COMPOSER_EXIT: '1' };

afterEach(cleanUp);

describe('.ai/hooks/check.sh', { timeout: 30_000 }, () => {
    it('checks a change made through Bash in the current worktree', async () => {
        const { dir } = await makeRepo();
        write(join(dir, 'app.php'));

        const passed = await stop(dir);

        expect(passed.calls).toEqual([`${dir} composer check`]);
        expect(passed.lockWaits).toEqual(['0']);
        expect(passed.stdout).toBe('');
        expect(passed.code).toBe(0);

        write(join(dir, 'app.php'), 'broken\n');
        const failed = await stop(dir, { env: failing });

        expect(composerChecks(failed.calls)).toHaveLength(1);
        expect(JSON.parse(failed.stdout)).toMatchObject({ decision: 'block' });
    });

    it('checks a worktree an edit landed in', async () => {
        const { dir, addWorktree } = await makeRepo();
        const worktree = await addWorktree('x');
        write(join(worktree, 'app.php'));

        const post = await edited(dir, join(worktree, 'app.php'));
        const { calls } = await stop(dir);

        expect(post.calls).toEqual([]);
        expect(post.stdout).toBe('');
        expect(calls).toEqual([`${worktree} composer check`]);
    });

    it('does not run composer check again when nothing changed since it passed', async () => {
        const { dir } = await makeRepo();
        write(join(dir, 'app.php'));
        await stop(dir);

        const { calls } = await stop(dir);

        expect(calls).toEqual([]);
    });

    it('checks again after a file that passed changes again', async () => {
        const { dir } = await makeRepo();
        write(join(dir, 'app.php'));
        await stop(dir);
        write(join(dir, 'app.php'), 'changed again\n');

        const { calls } = await stop(dir);

        expect(composerChecks(calls)).toHaveLength(1);
    });

    it('checks again after a failure', async () => {
        const { dir } = await makeRepo();
        write(join(dir, 'app.php'));
        await stop(dir, { env: failing });

        const { calls } = await stop(dir);

        expect(composerChecks(calls)).toHaveLength(1);
    });

    it('skips a worktree with no uncommitted changes', async () => {
        const { dir, addWorktree } = await makeRepo();
        const worktree = await addWorktree('x');
        write(join(dir, 'app.php'));
        await git(dir, 'add', 'app.php');
        await git(dir, 'commit', '-q', '-m', 'Add app.php');
        await edited(dir, join(worktree, 'README.md'));

        const { calls, code, stdout } = await stop(dir);

        expect(calls).toEqual([]);
        expect(stdout).toBe('');
        expect(code).toBe(0);
    });

    it('only formats and checks Markdown when only Markdown changed', async () => {
        const { dir } = await makeRepo();
        write(join(dir, 'README.md'));
        write(join(dir, 'docs/notes.md'));

        const { calls } = await stop(dir);

        expect(calls).toEqual([
            `${dir} vp fmt --no-error-on-unmatched-pattern README.md docs/notes.md`,
            `${dir} vp check --no-error-on-unmatched-pattern README.md docs/notes.md`,
        ]);
    });

    it('passes Markdown that the formatter ignores', async () => {
        const { dir } = await makeRepo();
        write(join(dir, 'README.md'));
        const ignored = { STUB_VP_IGNORED: 'README.md' };

        const first = await stop(dir, { env: ignored });
        const second = await stop(dir, { env: ignored });

        expect(first.calls).toEqual([
            `${dir} vp fmt --no-error-on-unmatched-pattern README.md`,
            `${dir} vp check --no-error-on-unmatched-pattern README.md`,
        ]);
        expect(first.stdout).toBe('');
        expect(second.calls).toEqual([]);
    });

    it('hands a failure back to the agent', async () => {
        const { dir } = await makeRepo();
        write(join(dir, 'app.php'));
        const output = Array.from({ length: 100 }, (_, i) => `line ${i + 1}`);

        const { stdout, code } = await stop(dir, {
            env: { ...failing, STUB_COMPOSER_OUTPUT: output.join('\n') },
        });

        const result = JSON.parse(stdout);
        expect(result.decision).toBe('block');
        expect(result.reason).toContain('composer check');
        expect(result.reason).toContain('line 100');
        expect(result.reason).toContain('line 21');
        expect(result.reason).not.toContain('line 20\n');
        expect(code).toBe(0);
    });

    it('lets the turn end when stop_hook_active is true and the check fails again', async () => {
        const { dir } = await makeRepo();
        write(join(dir, 'app.php'));

        const { stdout, calls } = await stop(dir, {
            stopHookActive: true,
            env: failing,
        });

        expect(composerChecks(calls)).toHaveLength(1);
        const result = JSON.parse(stdout);
        expect(result.decision).toBeUndefined();
        expect(result.systemMessage).toContain('composer check');
    });

    it('does not block when another test run holds the database', async () => {
        const { dir } = await makeRepo();
        write(join(dir, 'app.php'));
        const busy = {
            ...failing,
            STUB_COMPOSER_OUTPUT:
                'Another test run is using the app_test database.',
        };

        const first = await stop(dir, { env: busy });
        const second = await stop(dir);

        const result = JSON.parse(first.stdout);
        expect(result.decision).toBeUndefined();
        expect(result.systemMessage).toContain('composer check');
        expect(composerChecks(second.calls)).toHaveLength(1);
    });

    it('ignores PostToolUse input without a file path', async () => {
        const { dir } = await makeRepo();

        const result = await runHook(
            {
                hook_event_name: 'PostToolUse',
                session_id: sessionId,
                cwd: dir,
                tool_name: 'Edit',
                tool_input: {},
            },
            { projectDir: dir },
        );

        expect(result).toMatchObject({ code: 0, stdout: '', stderr: '' });
    });

    it("runs the check in the hook's own process group, which Claude Code ends at the timeout", async () => {
        const { dir } = await makeRepo();
        write(join(dir, 'app.php'));

        const { childPids } = await stop(dir, {
            env: { STUB_COMPOSER_CHILD_SLEEP: '30', STUB_COMPOSER_SLEEP: '30' },
            killGroupWhenComposerRuns: true,
        });
        await new Promise((done) => setTimeout(done, 200));

        expect(childPids).toHaveLength(1);
        expect(isAlive(childPids[0])).toBe(false);

        const { calls } = await stop(dir);
        expect(composerChecks(calls)).toHaveLength(1);
    });
});
