import {
    test,
    expect,
    configure,
    loginAsAdmin,
    createRule,
    deleteAllRules,
    addToCart,
    expectBlocked,
    expectAllowed,
    detectClientIp,
    createGuestCart,
    placeGuestOrder,
} from './salesblock-by-ip';

const OTHER_IP = '203.0.113.5';

/**
 * Shared test cases for Luma and Hyva, so both themes are covered with the very same assertions
 *
 * Rules apply to the whole store, so every test starts without rules and the tests run one after another
 */
export function defineSalesBlockByIpTests(theme: string) {
    test.describe.configure({mode: 'serial'});

    let clientIp: string;

    test.beforeEach(async function ({page}) {
        await configure(page, theme);
        await loginAsAdmin(page);
        await deleteAllRules(page);
        clientIp ??= await detectClientIp(page);
    });

    test.afterAll(async function ({browser}) {
        const page = await browser.newPage({baseURL: process.env.TEST_URL, ignoreHTTPSErrors: true});
        try {
            await configure(page, theme);
            await loginAsAdmin(page);
            await deleteAllRules(page);
        } finally {
            await page.close();
        }
    });

    test('adds a product to the cart without any rule', async function ({page}) {
        await addToCart(page);
        await expectAllowed(page);
    });

    test('blocks add-to-cart for the IP of the visitor', async function ({page}) {
        await createRule(page, clientIp);
        await addToCart(page);
        await expectBlocked(page, clientIp);
    });

    test('blocks add-to-cart for a range that includes the visitor', async function ({page}) {
        const range = clientIp.includes(':') ? clientIp + '/128' : clientIp + '/32';
        await createRule(page, OTHER_IP + ', ' + range);
        await addToCart(page);
        await expectBlocked(page, clientIp);
        await expect(page.getByText(range)).toHaveCount(0);
    });

    test('allows add-to-cart for a rule with another IP', async function ({page}) {
        await createRule(page, OTHER_IP);
        await addToCart(page);
        await expectAllowed(page);
    });

    test('does not let a spoofed X-Forwarded-For header bypass a rule', async function ({page}) {
        await createRule(page, clientIp);
        await addToCart(page, {'X-Forwarded-For': OTHER_IP, 'Client-IP': OTHER_IP});
        await expectBlocked(page, clientIp);
    });

    test('does not block a visitor with a spoofed X-Forwarded-For header of a blocked IP', async function ({page}) {
        await createRule(page, OTHER_IP);
        await addToCart(page, {'X-Forwarded-For': OTHER_IP});
        await expectAllowed(page);
    });

    test.describe('behind a trusted proxy', function () {
        const headers = {'X-Forwarded-For': '8.8.8.8, 198.51.100.7'};

        test.beforeEach(async function ({page}) {
            await configure(page, theme, {'salesblock/settings/trusted_proxies': clientIp});
            const proxyIp = await detectClientIp(page);
            await configure(page, theme, {'salesblock/settings/trusted_proxies': [clientIp, proxyIp].join(',')});
        });

        test('blocks the rightmost untrusted IP of X-Forwarded-For', async function ({page}) {
            await createRule(page, '198.51.100.7');
            await addToCart(page, headers);
            await expectBlocked(page, '198.51.100.7');
        });

        test('ignores a forged leftmost IP of X-Forwarded-For', async function ({page}) {
            await createRule(page, '8.8.8.8');
            await addToCart(page, headers);
            await expectAllowed(page);
        });
    });

    test('does not block when SalesBlock is disabled', async function ({page}) {
        await configure(page, theme, {'salesblock/settings/enabled': 0});
        await createRule(page, clientIp);
        await addToCart(page);
        await expectAllowed(page);
    });

    test('refuses a guest order via the REST API from a blocked IP', async function ({page}) {
        const cartId = await createGuestCart(page);
        await createRule(page, clientIp);

        const response = await placeGuestOrder(page, cartId);
        expect(response.ok(), 'Placing the order').toBeFalsy();
        expect(await response.text()).toContain(`Your IP address ${clientIp} is not allowed to place orders`);
    });
}
