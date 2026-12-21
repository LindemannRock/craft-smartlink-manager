import assert from 'node:assert/strict';
import {createHash} from 'node:crypto';
import {spawnSync} from 'node:child_process';
import {
    accessSync,
    chmodSync,
    constants as fsConstants,
    cpSync,
    existsSync,
    mkdirSync,
    mkdtempSync,
    readFileSync,
    readdirSync,
    rmSync,
    statSync,
    symlinkSync,
    writeFileSync,
} from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import test from 'node:test';

const packageRoot = path.resolve(import.meta.dirname, '../..');
const hookSource = path.join(packageRoot, '.githooks/pre-commit');
const qualityCheckSource = path.join(packageRoot, 'scripts/check-quality-platform.php');

const workspaceCall = 'ddev:exec cd plugins/smartlink-manager && composer ci';
const platformCall = 'composer:check-platform-reqs --no-interaction';
const qualityCall = 'php:scripts/check-quality-platform.php';
const ciCall = 'composer:ci';

function executable(pathname, source) {
    writeFileSync(pathname, source, {mode: 0o700});
    chmodSync(pathname, 0o700);
}

function fileSnapshot(root) {
    const entries = [];
    const visit = (directory) => {
        for (const entry of readdirSync(directory, {withFileTypes: true})) {
            const pathname = path.join(directory, entry.name);
            if (entry.isDirectory()) {
                visit(pathname);
                continue;
            }
            const relative = path.relative(root, pathname);
            const mode = (statSync(pathname).mode & 0o777).toString(8);
            const digest = createHash('sha256').update(readFileSync(pathname)).digest('hex');
            entries.push(`${relative}:${mode}:${digest}`);
        }
    };
    visit(root);
    return entries.sort();
}

function fixture({
    packagePath = 'smartlink-manager',
    ddevConfig = false,
    tools = ['ddev', 'php', 'composer'],
    ddevExit = 0,
    platformExit = 0,
    qualityExit = 0,
    ciExit = 0,
} = {}) {
    const root = mkdtempSync(path.join(os.tmpdir(), 'smartlink-manager-hook-'));
    const currentPackage = path.join(root, packagePath);
    const callerRoot = path.join(root, 'caller');
    const binRoot = path.join(root, 'bin');
    const logPath = path.join(root, 'commands.log');
    mkdirSync(path.join(currentPackage, '.githooks'), {recursive: true});
    mkdirSync(callerRoot);
    mkdirSync(binRoot);
    cpSync(hookSource, path.join(currentPackage, '.githooks/pre-commit'));
    writeFileSync(path.join(currentPackage, 'sentinel.txt'), 'must remain byte-identical\n');
    if (ddevConfig) {
        mkdirSync(path.join(root, '.ddev'));
        writeFileSync(path.join(root, '.ddev/config.yaml'), 'php_version: "8.3"\n');
    }

    const record = (tool) => `#!/bin/sh\nprintf '${tool}:%s\\n' "$*" >> "$SMARTLINK_MANAGER_HOOK_TEST_LOG"\nprintf '%s\\n' "$PWD" >> "$SMARTLINK_MANAGER_HOOK_TEST_LOG.cwd"\n`;
    const mocks = {
        ddev: `${record('ddev')}exit ${ddevExit}\n`,
        php: `${record('php')}[ "$*" = "scripts/check-quality-platform.php" ] && exit ${qualityExit}\nexit 92\n`,
        composer: `${record('composer')}[ "$1" = "check-platform-reqs" ] && exit ${platformExit}\n[ "$*" = "ci" ] && exit ${ciExit}\nexit 91\n`,
    };
    for (const tool of tools) {
        executable(path.join(binRoot, tool), mocks[tool]);
    }
    // PATH holds only the mocks plus dirname, so real tools in /usr/bin can never run.
    symlinkSync('/usr/bin/dirname', path.join(binRoot, 'dirname'));

    const before = fileSnapshot(currentPackage);
    const lines = (pathname) => existsSync(pathname) ? readFileSync(pathname, 'utf8').trimEnd().split('\n') : [];

    return {
        root,
        packageRoot: currentPackage,
        before,
        run: () => spawnSync('/bin/bash', [path.join(currentPackage, '.githooks/pre-commit')], {
            cwd: callerRoot,
            encoding: 'utf8',
            env: {...process.env, BASH_ENV: '', PATH: binRoot, SMARTLINK_MANAGER_HOOK_TEST_LOG: logPath},
        }),
        calls: () => lines(logPath),
        directories: () => [...new Set(lines(`${logPath}.cwd`))],
        snapshot: () => fileSnapshot(currentPackage),
        cleanup: () => rmSync(root, {recursive: true, force: true}),
    };
}

const workspace = {packagePath: 'plugins/smartlink-manager', ddevConfig: true};

function verifyHook(options, {status, calls, stderr}) {
    const current = fixture(options);
    try {
        const result = current.run();
        assert.equal(result.status, status, result.stderr);
        assert.deepEqual(current.calls(), calls);
        if (calls.length > 0) {
            const expected = calls[0].startsWith('ddev:') ? current.root : current.packageRoot;
            assert.deepEqual(
                current.directories().map((directory) => path.basename(directory)),
                [path.basename(expected)],
            );
        }
        if (stderr) {
            assert.match(result.stderr, stderr);
        }
        assert.deepEqual(current.snapshot(), current.before);
    } finally {
        current.cleanup();
    }
}

test('workspace hook runs only read-only composer ci through DDEV', () => {
    verifyHook(workspace, {status: 0, calls: [workspaceCall]});
});

test('workspace hook preserves DDEV failure without host fallback or mutation', () => {
    verifyHook({...workspace, ddevExit: 37}, {status: 37, calls: [workspaceCall], stderr: /failed in DDEV \(exit 37\)/});
});

test('workspace hook fails without host fallback when DDEV is unavailable', () => {
    verifyHook({...workspace, tools: ['php', 'composer']}, {status: 127, calls: [], stderr: /DDEV is unavailable/});
});

test('standalone hook checks platform and quality tools before composer ci', async (context) => {
    for (const [label, options] of [
        ['ordinary clone with DDEV installed', {}],
        ['clone without DDEV installed', {tools: ['php', 'composer']}],
        ['workspace-like path without a DDEV project', {packagePath: 'plugins/smartlink-manager'}],
        ['differently named directory inside a DDEV project', {packagePath: 'plugins/another-clone', ddevConfig: true}],
    ]) {
        await context.test(label, () => {
            verifyHook(options, {status: 0, calls: [platformCall, qualityCall, ciCall]});
        });
    }
});

test('standalone hook stops at the first failure and preserves its status', async (context) => {
    for (const [label, options, expected] of [
        ['PHP unavailable', {tools: ['ddev', 'composer']}, {status: 127, calls: [], stderr: /require PHP/}],
        ['Composer unavailable', {tools: ['ddev', 'php']}, {status: 127, calls: [], stderr: /require Composer/}],
        ['platform validation', {platformExit: 42}, {status: 42, calls: [platformCall], stderr: /\(exit 42\)/}],
        ['quality tools', {qualityExit: 43}, {status: 43, calls: [platformCall, qualityCall], stderr: /\(exit 43\)/}],
        ['composer ci', {ciExit: 44}, {status: 44, calls: [platformCall, qualityCall, ciCall], stderr: /\(exit 44\)/}],
    ]) {
        await context.test(label, () => verifyHook(options, expected));
    }
});

test('hook is executable and contains no mutable or expanded gate entry point', () => {
    assert.notEqual(statSync(hookSource).mode & 0o100, 0);
    accessSync(hookSource, fsConstants.X_OK);
    const source = readFileSync(hookSource, 'utf8');
    assert.doesNotMatch(source, /(?:vendor\/bin\/(?:phpstan|ecs)|composer\s+(?:fix-cs|test|ci:full|quality-gate)|--fix|phpunit|npm\s|node\s|act\s)/i);
});

// These cases run the check under PHP against a stub analyser, never the installed tools.
const phpUnavailable = spawnSync('php', ['-n', '-r', 'exit(0);']).status === 0 ? false : 'PHP is unavailable';

function runQualityCheck({analyserExit = 0, installed = true} = {}) {
    const root = mkdtempSync(path.join(os.tmpdir(), 'smartlink-manager-quality-check-'));
    try {
        const currentPackage = path.join(root, 'clone/nested/smartlink-manager');
        const temporaryRoot = path.join(root, 'tmp');
        const reportPath = path.join(root, 'report.json');
        mkdirSync(path.join(currentPackage, 'scripts'), {recursive: true});
        mkdirSync(temporaryRoot);
        cpSync(qualityCheckSource, path.join(currentPackage, 'scripts/check-quality-platform.php'));
        if (installed) {
            mkdirSync(path.join(currentPackage, 'vendor/bin'), {recursive: true});
            writeFileSync(path.join(currentPackage, 'vendor/autoload.php'), '<?php\n');
            writeFileSync(path.join(currentPackage, 'vendor/bin/phpstan'), `<?php
$probe = $argv[count($argv) - 1];
file_put_contents('${reportPath.replace(/[\\']/g, '\\$&')}', json_encode([
    'command' => $argv[1],
    'probe' => $probe,
    'source' => file_get_contents($probe),
]));
fwrite(STDOUT, "stub analyser output\\n");
fwrite(STDERR, "stub analyser error\\n");
exit(${analyserExit});
`);
        }
        const before = fileSnapshot(currentPackage);
        const result = spawnSync('php', ['-n', 'scripts/check-quality-platform.php'], {
            cwd: currentPackage,
            encoding: 'utf8',
            env: {PATH: process.env.PATH, TMPDIR: temporaryRoot},
        });
        assert.deepEqual(fileSnapshot(currentPackage), before);
        return {
            result,
            temporaryRoot,
            leftovers: readdirSync(temporaryRoot),
            report: existsSync(reportPath) ? JSON.parse(readFileSync(reportPath, 'utf8')) : null,
        };
    } finally {
        rmSync(root, {recursive: true, force: true});
    }
}

test('quality-tool check analyses one temporary probe and removes it', {skip: phpUnavailable}, () => {
    const {result, temporaryRoot, leftovers, report} = runQualityCheck();
    assert.equal(result.status, 0, result.stderr);
    assert.equal(report.command, 'analyse');
    assert.equal(path.dirname(report.probe), temporaryRoot);
    assert.match(path.basename(report.probe), /^smartlink-manager-quality-platform-[a-f0-9]{16}\.php$/);
    assert.equal((report.source.match(/#\[CoversClass\(/g) ?? []).length, 2);
    assert.deepEqual(leftovers, []);
});

test('quality-tool check preserves analyser failure and still removes its probe', {skip: phpUnavailable}, () => {
    const {result, leftovers, report} = runQualityCheck({analyserExit: 45});
    assert.equal(result.status, 45, result.stderr);
    assert.notEqual(report, null);
    assert.match(result.stderr, /stub analyser output/);
    assert.match(result.stderr, /stub analyser error/);
    assert.deepEqual(leftovers, []);
});

test('quality-tool check fails clearly when dependencies are not installed', {skip: phpUnavailable}, () => {
    const {result, leftovers, report} = runQualityCheck({installed: false});
    assert.equal(result.status, 2);
    assert.match(result.stderr, /composer install/);
    assert.equal(report, null);
    assert.deepEqual(leftovers, []);
});
