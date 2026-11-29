import {test, expect, configure, loginAsAdmin, deleteAllRules, adminPath, LUMA_THEME} from './lib/salesblock-by-ip';
import {Page} from '@playwright/test';

test.use({trace: 'off', video: 'off', screenshot: 'off'});

async function openRuleForm(page: Page, label: string, pattern: string) {
    await page.goto(`/${adminPath()}/salesblock/rule/form/`);
    await page.locator('input[name="label"]').fill(label);
    await page.getByRole('button', {name: 'Add new condition'}).click();
    await page.locator('select.salesblock-rule-condition').first().selectOption({label: 'Match an IP address'});
    await page.locator('input.salesblock-rule-condition').first().fill(pattern);
}

test.describe('SalesBlock by IP (Admin)', function () {
    test.describe.configure({mode: 'serial'});

    test.beforeEach(async function ({page}) {
        await configure(page, LUMA_THEME);
        await loginAsAdmin(page);
    });

    test.afterAll(async function ({browser}) {
        const page = await browser.newPage({baseURL: process.env.TEST_URL, ignoreHTTPSErrors: true});
        try {
            await configure(page, LUMA_THEME);
            await loginAsAdmin(page);
            await deleteAllRules(page);
        } finally {
            await page.close();
        }
    });

    test('shows the trusted proxies setting', async function ({page}) {
        await page.goto(`/${adminPath()}/admin/system_config/edit/section/salesblock/`);
        await expect(page.locator('#salesblock_settings_trusted_proxies')).toBeAttached();
        await expect(page.locator('label[for="salesblock_settings_trusted_proxies"]')).toContainText('Trusted proxies');
    });

    test('offers the IP matcher in the rule form', async function ({page}) {
        await page.goto(`/${adminPath()}/salesblock/rule/form/`);
        await page.getByRole('button', {name: 'Add new condition'}).click();
        await expect(page.locator('select.salesblock-rule-condition option', {hasText: 'Match an IP address'}))
            .toHaveCount(1);
    });

    test('saves a rule with a valid IP pattern', async function ({page}) {
        await openRuleForm(page, 'Playwright valid IP rule', '192.168.1.0/24, 2001:db8::1');
        await page.locator('#save').click();
        await expect(page.getByText('Rule has been saved')).toBeVisible();
    });

    test('rejects a rule with an invalid IP pattern', async function ({page}) {
        await openRuleForm(page, 'Playwright invalid IP rule', '192.168.1.*');
        await page.locator('#save').click();
        await expect(page.getByText('IP pattern "192.168.1.*" is invalid').first()).toBeVisible();
        await expect(page.getByText('Rule has been saved')).toHaveCount(0);
    });
});
