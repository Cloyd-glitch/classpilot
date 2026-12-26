import { expect, test } from '@playwright/test';
import fs from 'node:fs';

test.describe('ClassPilot core browser flows', () => {
    test('landing page loads and light/dark theme toggle persists', async ({ page }) => {
        const errors = [];
        page.on('pageerror', (err) => errors.push(err.message));

        await page.goto('/');
        await expect(
            page.getByRole('heading', { name: 'Run your whole school from one calm dashboard' }),
        ).toBeVisible();

        const toggle = page.getByRole('button', { name: /switch to (light|dark) theme/i });
        const wasDark = await page.evaluate(() =>
            document.documentElement.classList.contains('dark'),
        );
        await toggle.click();

        const isDarkAfterClick = await page.evaluate(() =>
            document.documentElement.classList.contains('dark'),
        );
        expect(isDarkAfterClick).toBe(!wasDark);

        await page.reload();
        const isDarkAfterReload = await page.evaluate(() =>
            document.documentElement.classList.contains('dark'),
        );
        expect(isDarkAfterReload).toBe(isDarkAfterClick);
        expect(errors).toEqual([]);
    });

    test('school sign-up, academic setup, and sign-out work end-to-end', async ({ page }) => {
        const unique = Date.now();
        const slug = `e2e-${unique}`;
        const email = `principal-${unique}@e2e.test`;

        await page.goto('/register-school');
        await page.getByLabel('School name').fill(`E2E Academy ${unique}`);
        await page.getByLabel('School subdomain slug').fill(slug);
        await page.getByLabel('Administrator name').fill('Principal E2E');
        await page.getByLabel('Administrator email').fill(email);
        await page.getByLabel('Password', { exact: true }).fill('StrongPass123!');
        await page.getByLabel('Confirm password').fill('StrongPass123!');
        await page.getByRole('button', { name: 'Create school workspace' }).click();

        // New admins must verify their email before reaching the dashboard
        await expect(page).toHaveURL(/\/email\/verify$/);
        await expect(
            page.getByRole('heading', { name: 'Verify your email address' }),
        ).toBeVisible();

        // The log mailer writes the verification email to storage/logs/laravel.log
        const log = fs.readFileSync('storage/logs/laravel.log', 'utf8');
        const verifyLinks = [
            ...log.matchAll(/https?:\/\/[^\s"'<>]*\/email\/verify\/\d+\/[a-f0-9]+\?[^\s"'<>]*/g),
        ];
        const verifyUrl = verifyLinks.at(-1)?.[0].replaceAll('&amp;', '&');
        expect(verifyUrl, 'verification link in laravel.log').toBeTruthy();

        await page.goto(verifyUrl);
        await expect(page).toHaveURL(/\/dashboard$/);
        await expect(page.getByRole('heading', { name: `E2E Academy ${unique}` })).toBeVisible();

        await page.getByRole('link', { name: 'Academics' }).first().click();
        await expect(page).toHaveURL(/\/academics$/);
        await expect(page.getByRole('heading', { name: 'Academic Structure' })).toBeVisible();

        await page.getByRole('button', { name: 'Account menu' }).click();
        await page.getByRole('menuitem', { name: 'Log out' }).click();
        await expect(page).toHaveURL(/\/login$/);
    });

    test('seeded teacher can record attendance and enter gradebook scores', async ({ page }) => {
        const errors = [];
        page.on('pageerror', (err) => errors.push(err.message));

        await page.goto('/login');
        await page.getByLabel('Email address').fill('teacher@lincoln.test');
        await page.getByLabel('Password').fill('password');
        await page.getByRole('button', { name: 'Sign in' }).click();

        await expect(page).toHaveURL(/\/dashboard$/);
        await page.getByRole('link', { name: 'Classes' }).first().click();
        await expect(page).toHaveURL(/\/classes$/);

        // Quick-mark attendance
        await page.getByRole('link', { name: 'Attendance' }).first().click();
        await expect(page).toHaveURL(/\/classes\/\d+\/attendance$/);
        await expect(page.getByText('Student, Alex').first()).toBeVisible();

        await page.getByRole('button', { name: 'Mark All Present' }).click();
        await page.getByRole('button', { name: 'Save Attendance' }).click();
        await expect(page.getByRole('status').last()).toContainText('Attendance saved for');

        // Configure gradebook category, assessment, and save score
        await page.getByRole('link', { name: 'Gradebook' }).first().click();
        await expect(page).toHaveURL(/\/classes\/\d+\/gradebook$/);

        await page.getByLabel('Name').fill('Quizzes');
        await page.getByLabel('Weight (%)').fill('100');
        await page.locator('form:has(#cat_name) button[type="submit"]').click();
        await expect(page.getByText("Category 'Quizzes' added.")).toBeVisible();

        await page.getByLabel('Title').fill('E2E Quiz 1');
        await page.getByLabel('Max Points').fill('50');
        await page.locator('form:has(#assess_title) button[type="submit"]').click();
        await expect(page.getByText("Assessment 'E2E Quiz 1' created.")).toBeVisible();

        await page.getByLabel('E2E Quiz 1 score for Alex Student').fill('45');
        await page.getByRole('button', { name: 'Save Scores' }).click();
        await expect(page.getByText('90.00%')).toBeVisible();
        await expect(page.getByText('A-', { exact: true })).toBeVisible();

        expect(errors).toEqual([]);
    });

    test('seeded admin can schedule recurring calendar event and publish pinned announcement', async ({
        page,
    }) => {
        const errors = [];
        page.on('pageerror', (err) => errors.push(err.message));

        await page.goto('/login');
        await page.getByLabel('Email address').fill('admin@lincoln.test');
        await page.getByLabel('Password').fill('password');
        await page.getByRole('button', { name: 'Sign in' }).click();

        await expect(page).toHaveURL(/\/dashboard$/);

        // Schedule recurring calendar event
        await page.getByRole('link', { name: 'Calendar' }).first().click();
        await expect(page).toHaveURL(/\/calendar$/);

        await page.getByLabel('Event Title').fill('E2E Faculty Huddle');
        await page.getByLabel('Recurrence').selectOption('weekly');
        await page.getByRole('button', { name: 'Add Event' }).click();

        await expect(page.getByRole('status').last()).toContainText(
            "Event 'E2E Faculty Huddle' added to calendar.",
        );
        await expect(page.getByText('E2E Faculty Huddle').first()).toBeVisible();

        // Publish pinned announcement
        await page.getByRole('link', { name: 'Announcements' }).first().click();
        await expect(page).toHaveURL(/\/announcements$/);

        await page.getByLabel('Title').fill('E2E Campus Notice');
        await page.getByLabel('Message').fill('Please review the updated academic calendar.');
        await page.getByLabel('Pin announcement to top').check();
        await page.getByRole('button', { name: 'Publish Announcement' }).click();

        await expect(page.getByRole('status').last()).toContainText(
            "Announcement 'E2E Campus Notice' published",
            { timeout: 30_000 },
        );
        await expect(page.getByRole('heading', { name: 'E2E Campus Notice' })).toBeVisible();

        // Confirm dashboard shows the pinned announcement
        await page.getByRole('link', { name: 'Dashboard' }).first().click();
        await expect(page.getByRole('heading', { name: 'E2E Campus Notice' })).toBeVisible();

        expect(errors).toEqual([]);
    });

    test('seeded teacher can generate and download an attendance summary PDF', async ({ page }) => {
        const errors = [];
        page.on('pageerror', (err) => errors.push(err.message));

        await page.goto('/login');
        await page.getByLabel('Email address').fill('teacher@lincoln.test');
        await page.getByLabel('Password').fill('password');
        await page.getByRole('button', { name: 'Sign in' }).click();

        await expect(page).toHaveURL(/\/dashboard$/);
        await page.getByRole('link', { name: 'Reports' }).first().click();
        await expect(page).toHaveURL(/\/reports$/);
        await expect(page.getByRole('heading', { name: 'Reports', exact: true })).toBeVisible();

        await page.getByRole('button', { name: 'Generate Attendance Summary' }).click();
        await expect(page.getByRole('status')).toContainText('Report queued', { timeout: 30_000 });

        const downloadLink = page.getByRole('link', { name: /Download PDF/ }).first();
        await expect(downloadLink).toBeVisible({ timeout: 30_000 });

        const [download] = await Promise.all([page.waitForEvent('download'), downloadLink.click()]);
        expect(download.suggestedFilename()).toMatch(/^attendance-summary-.*\.pdf$/);
        expect(errors).toEqual([]);
    });

    test('seeded parent can view Family Portal read-only and cannot access admin routes', async ({
        page,
    }) => {
        const errors = [];
        page.on('pageerror', (err) => errors.push(err.message));

        await page.goto('/login');
        await page.getByLabel('Email address').fill('parent@lincoln.test');
        await page.getByLabel('Password').fill('password');
        await page.getByRole('button', { name: 'Sign in' }).click();

        await expect(page).toHaveURL(/\/dashboard$/);
        await expect(page.getByRole('link', { name: 'Open Family Portal' })).toBeVisible();

        await page.getByRole('link', { name: 'Open Family Portal' }).click();
        await expect(page).toHaveURL(/\/portal$/);
        await expect(page.getByRole('heading', { name: 'Family Portal' })).toBeVisible();
        await expect(page.getByText('Read-Only')).toBeVisible();
        await expect(page.getByText('Alex Student')).toBeVisible();
        await expect(page.getByText('Jordan Parent (Guardian)')).toBeVisible();

        const forbiddenResponse = await page.goto('/students');
        expect(forbiddenResponse?.status()).toBe(403);
        expect(errors).toEqual([]);
    });
});
