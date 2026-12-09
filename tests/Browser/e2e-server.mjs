import { spawn, spawnSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const host = '127.0.0.1';
const port = process.env.E2E_PORT || '8099';
const appUrl = `http://${host}:${port}`;

function resolvePhpBinary() {
    if (process.env.PHP_BINARY) {
        return process.env.PHP_BINARY;
    }

    const probe = spawnSync('php', ['-v'], { stdio: 'ignore' });
    if (probe.status === 0) {
        return 'php';
    }

    if (process.platform === 'win32') {
        const laragonPhpRoot = 'C:\\laragon\\bin\\php';
        if (fs.existsSync(laragonPhpRoot)) {
            const dirs = fs.readdirSync(laragonPhpRoot).sort().reverse();
            for (const dir of dirs) {
                const candidate = path.join(laragonPhpRoot, dir, 'php.exe');
                if (fs.existsSync(candidate)) {
                    return candidate;
                }
            }
        }
    }

    console.error('Unable to locate PHP executable in PATH or C:\\laragon\\bin\\php.');
    process.exit(1);
}

if (!fs.existsSync(path.resolve('.env'))) {
    console.error(
        'Missing .env file. Run "cp .env.example .env" and "php artisan key:generate" first.',
    );
    process.exit(1);
}

if (!fs.existsSync(path.resolve('public/build/manifest.json'))) {
    const build = spawnSync('npm', ['run', 'build'], {
        stdio: 'inherit',
        shell: process.platform === 'win32',
    });
    if (build.status !== 0) {
        process.exit(build.status ?? 1);
    }
}

const php = resolvePhpBinary();
const env = {
    ...process.env,
    APP_ENV: 'local',
    APP_URL: appUrl,
    DB_DATABASE: process.env.E2E_DB_DATABASE || 'classpilot_test',
    MAIL_MAILER: 'log',
    QUEUE_CONNECTION: 'sync',
};

function runArtisan(args) {
    const result = spawnSync(php, ['artisan', ...args], { env, stdio: 'inherit' });
    if (result.status !== 0) {
        process.exit(result.status ?? 1);
    }
}

runArtisan(['config:clear']);
runArtisan(['migrate:fresh', '--seed', '--force']);

const server = spawn(php, ['artisan', 'serve', `--host=${host}`, `--port=${port}`], {
    env,
    stdio: 'inherit',
});

function shutdown() {
    if (!server.killed) {
        server.kill('SIGTERM');
    }
}

process.on('SIGINT', () => {
    shutdown();
    process.exit(0);
});

process.on('SIGTERM', () => {
    shutdown();
    process.exit(0);
});

server.on('exit', (code) => {
    process.exit(code ?? 0);
});
