import { expect, test } from '@playwright/test';

test.describe('Accessibility, motion, and low-end resilience', () => {
    test('landing page is keyboard navigable with visible focus and skip link', async ({
        page,
    }) => {
        const errors = [];
        page.on('pageerror', (err) => errors.push(err.message));

        await page.goto('/');
        await expect(
            page.getByRole('heading', { name: 'Run your whole school from one calm dashboard' }),
        ).toBeVisible();

        // First Tab stop is the skip link
        await page.keyboard.press('Tab');
        const skipLink = page.getByRole('link', { name: 'Skip to content' });
        await expect(skipLink).toBeFocused();

        // Skip link moves focus/scroll to main content
        await page.keyboard.press('Enter');
        await expect(page).toHaveURL(/#main-content$/);

        // Tab through header controls; every stop must be a focusable element
        // with a visible focus indicator
        const seen = new Set();
        for (let i = 0; i < 12; i++) {
            await page.keyboard.press('Tab');
            const info = await page.evaluate(() => {
                const el = document.activeElement;
                if (!el || el === document.body) {
                    return null;
                }
                const style = window.getComputedStyle(el);
                return {
                    tag: el.tagName.toLowerCase(),
                    role: el.getAttribute('role'),
                    text: (el.textContent || '').trim().slice(0, 60),
                    outlineStyle: style.outlineStyle,
                    outlineWidth: style.outlineWidth,
                };
            });
            expect(info, `tab stop ${i + 1} should be an element`).not.toBeNull();
            seen.add(`${info.tag}:${info.text}`);
            // :focus-visible outline is 2px solid via the global base style
            expect(info.outlineStyle, `focus ring on "${info.text}"`).toBe('solid');
            expect(parseFloat(info.outlineWidth)).toBeGreaterThanOrEqual(2);
        }
        expect(seen.size).toBeGreaterThanOrEqual(5);
        expect(errors).toEqual([]);
    });

    test('login can be completed keyboard-only', async ({ page }) => {
        const errors = [];
        page.on('pageerror', (err) => errors.push(err.message));

        await page.goto('/login');
        await expect(page.getByRole('heading', { name: 'Sign in' })).toBeVisible();

        // Reach the email field by tabbing (bounded loop for layout changes)
        const email = page.getByLabel('Email address');
        for (
            let i = 0;
            i < 15 && !(await email.evaluate((el) => el === document.activeElement));
            i++
        ) {
            await page.keyboard.press('Tab');
        }
        await expect(email).toBeFocused();
        await page.keyboard.type('teacher@lincoln.test');

        await page.keyboard.press('Tab');
        const password = page.getByLabel('Password');
        await expect(password).toBeFocused();
        await page.keyboard.type('password');

        // Enter submits the form
        await page.keyboard.press('Enter');
        await expect(page).toHaveURL(/\/dashboard$/, { timeout: 15_000 });
        expect(errors).toEqual([]);
    });

    test('reduced motion shows static hero fallback without canvas', async ({ page }) => {
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await page.goto('/');
        await expect(
            page.getByRole('heading', { name: 'Run your whole school from one calm dashboard' }),
        ).toBeVisible();

        await expect(page.locator('canvas')).toHaveCount(0);
        await expect(page.getByRole('button', { name: 'Show 3D illustration' })).toHaveCount(0);
        await expect(page.locator('svg[viewBox="0 0 400 400"]')).toBeVisible();
    });

    test('hero falls back gracefully when WebGL is unavailable', async ({ page }) => {
        await page.addInitScript(() => {
            const original = HTMLCanvasElement.prototype.getContext;
            HTMLCanvasElement.prototype.getContext = function (type, ...args) {
                if (typeof type === 'string' && type.startsWith('webgl')) {
                    return null;
                }
                return original.call(this, type, ...args);
            };
        });

        const errors = [];
        page.on('pageerror', (err) => errors.push(err.message));

        await page.goto('/');
        await page.getByRole('button', { name: 'Show 3D illustration' }).click();
        await expect(page.getByRole('status')).toContainText('3D is unavailable');
        await expect(page.locator('canvas')).toHaveCount(0);
        await expect(page.locator('svg[viewBox="0 0 400 400"]')).toBeVisible();
        await expect(
            page.getByRole('heading', { name: 'Run your whole school from one calm dashboard' }),
        ).toBeVisible();
        expect(errors).toEqual([]);
    });

    test('dashboard campus uses a static preview for reduced motion', async ({ page }) => {
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await page.goto('/login');
        await page.getByLabel('Email address').fill('admin@lincoln.test');
        await page.getByLabel('Password').fill('password');
        await page.getByRole('button', { name: 'Sign in' }).click();
        await expect(page).toHaveURL(/\/dashboard$/);
        await page.getByRole('button', { name: 'View 3D campus' }).click();
        await expect(page.getByText('Showing a static campus illustration.')).toBeVisible();
        await expect(page.locator('canvas')).toHaveCount(0);
        await page.getByRole('button', { name: 'Hide 3D campus' }).click();
        await expect(page.getByRole('button', { name: 'View 3D campus' })).toBeVisible();
    });

    test('landing and login have no horizontal overflow at 200% zoom', async ({ page }) => {
        // ~200% zoom of a 1440x900 desktop viewport
        await page.setViewportSize({ width: 720, height: 450 });

        for (const path of ['/', '/login', '/pricing', '/faq']) {
            await page.goto(path);
            const overflow = await page.evaluate(
                () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
            );
            expect(overflow, `horizontal overflow on ${path}`).toBeLessThanOrEqual(1);
        }
    });

    test('landing stays usable on a throttled low-end profile', async ({ page }) => {
        const errors = [];
        page.on('pageerror', (err) => errors.push(err.message));

        const cdp = await page.context().newCDPSession(page);
        await cdp.send('Network.enable');
        await cdp.send('Network.emulateNetworkConditions', {
            offline: false,
            latency: 150,
            downloadThroughput: 1_600_000, // ~1.6 Mbps
            uploadThroughput: 750_000,
        });
        await cdp.send('Emulation.setCPUThrottlingRate', { rate: 4 });

        await page.goto('/', { waitUntil: 'domcontentloaded' });
        await expect(
            page.getByRole('heading', { name: 'Run your whole school from one calm dashboard' }),
        ).toBeVisible({ timeout: 30_000 });
        await expect(page.getByRole('link', { name: 'Pricing' }).first()).toBeVisible();
        expect(errors).toEqual([]);
    });
});
