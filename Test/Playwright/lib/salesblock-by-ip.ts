import {test, expect, Page} from '@playwright/test';

export {test, expect};

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const BLOCKED_MESSAGE = /Your IP address (\S+) is not allowed to place orders/;

const MESSAGE_TIMEOUT = 15000;

const SKU = 'salesblock-by-ip-product';
const PRODUCT_PATH = '/' + SKU + '.html';

const ADMIN_USER = {
    username: 'salesblock_by_ip',
    password: 'P@ssw0rd1234x',
    email: 'salesblock_by_ip@example.com',
    firstname: 'SalesBlock',
    lastname: 'ByIp',
    resources: [
        'Magento_Backend::admin',
        'Magento_Backend::dashboard',
        'Magento_Sales::sales',
        'Yireo_SalesBlock2::overview',
        'Yireo_SalesBlock2::rules',
        'Magento_Backend::stores',
        'Magento_Backend::stores_settings',
        'Magento_Config::config',
        'Yireo_SalesBlock2::config',
    ],
};

const address = {
    firstname: 'John',
    lastname: 'Doe',
    street: ['Main Street 1'],
    city: 'Amsterdam',
    postcode: '1000AA',
    country_id: 'NL',
    telephone: '0123456789',
    email: 'salesblock-by-ip@example.com',
};

const env = (name: string): string => (process.env[name] ?? '').trim();

export const adminPath = (): string =>
    (env('ADMIN_PATH') || env('MAGENTO_BACKEND_FRONTNAME') || 'admin').replace(/^\/+|\/+$/g, '');

/**
 * Configure the store via the Loki_FunctionalTests endpoint
 *
 * The endpoint falls back to Magento/luma whenever `theme` is missing, so the theme is passed with every call.
 * Secret keys in admin URLs are disabled, so that rules can be saved and deleted with a direct POST.
 */
export async function configure(page: Page, theme: string, settings: Record<string, string | number> = {}) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + env('TEST_TOKEN'), {
        form: {
            config: JSON.stringify({
                theme,
                product: {sku: SKU, name: 'SalesBlock By IP Product', price: 10, tax_class_id: 0, url_key: SKU},
                adminUser: ADMIN_USER,
                config: {
                    'carriers/flatrate/active': 1,
                    'payment/checkmo/active': 1,
                    'admin/security/use_form_key': 0,
                    'salesblock/settings/enabled': 1,
                    'salesblock/settings/destroy_cart': 0,
                    'salesblock/settings/trusted_proxies': '',
                    ...settings,
                },
            }),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    expect(data.error, 'Configure error').toBeFalsy();

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
    expect(data.result?.adminUser?.[0]?.errors ?? [], 'Configure admin user errors').toEqual([]);
    expect(data.result?.product?.errors ?? [], 'Configure product errors').toEqual([]);
}

export async function loginAsAdmin(page: Page) {
    await page.goto('/' + adminPath() + '/');

    const usernameField = page.locator('#username');
    if (await usernameField.count() > 0) {
        await usernameField.fill(ADMIN_USER.username);
        await page.locator('#login').fill(ADMIN_USER.password);
        await page.locator('.action-login').click();
        await expect(page.locator('#login'), 'Admin login failed').toHaveCount(0);
    }
}

async function getAdminFormKey(page: Page): Promise<string> {
    await page.goto(`/${adminPath()}/salesblock/rule/index/`);
    if (await page.locator('#username').count() > 0) {
        await loginAsAdmin(page);
        await page.goto(`/${adminPath()}/salesblock/rule/index/`);
    }

    const formKey = await page.evaluate(() => (window as any).FORM_KEY as string | undefined);
    expect(formKey, 'Admin form key').toBeTruthy();

    return formKey!;
}

async function postAdmin(page: Page, path: string, form: Record<string, string>): Promise<string> {
    const formKey = await getAdminFormKey(page);
    const response = await page.request.post(`/${adminPath()}/${path}/`, {
        form: {...form, form_key: formKey},
        maxRedirects: 0,
    });

    expect(response.status(), `Admin POST ${path}`).toBe(302);

    return response.headers()['location'] ?? '';
}

/**
 * Create an enabled rule via the admin save action, because the CLI command does not set the rule status
 */
export async function createRule(page: Page, pattern: string) {
    const location = await postAdmin(page, 'salesblock/rule/save', {
        label: 'Playwright IP rule',
        status: '1',
        conditions: JSON.stringify([{name: 'ip', value: pattern}]),
        frontend_label: '',
        frontend_text: '',
    });

    expect(location, `Saving a rule with pattern "${pattern}"`).toContain('salesblock/rule/index');
}

export async function deleteAllRules(page: Page) {
    const location = await postAdmin(page, 'salesblock/rule/delete', {
        namespace: 'salesblock_rule_grid',
        excluded: 'false',
    });

    expect(location, 'Deleting all rules').toContain('salesblock/rule/index');
}

/**
 * Add the product to the cart by submitting the form of the product page of the current theme
 *
 * The form is submitted natively, because the AJAX submit of Luma redirects to the product page while the messages
 * section is still being reloaded, which randomly loses the error message
 */
export async function addToCart(page: Page, headers: Record<string, string> = {}) {
    await page.setExtraHTTPHeaders(headers);
    await page.goto(PRODUCT_PATH);
    await page.waitForLoadState('networkidle');

    const form = page.locator('#product_addtocart_form');
    await expect(page.locator('#product-addtocart-button'), 'Add to cart button').toBeVisible();
    await expect(form.locator('input[name="form_key"]'), 'Form key of the product form').not.toHaveValue('');
    await Promise.all([
        page.waitForResponse(response => response.url().includes('checkout/cart/add')
            && response.request().method() === 'POST'),
        form.evaluate(element => HTMLFormElement.prototype.submit.call(element)),
    ]);
    await page.waitForLoadState('networkidle');
}

export async function getCartCount(page: Page): Promise<number> {
    const response = await page.request.get('/customer/section/load/?sections=cart&force_new_section_timestamp=true', {
        headers: {'X-Requested-With': 'XMLHttpRequest'},
    });
    expect(response.ok(), 'Customer data of the cart').toBeTruthy();
    const data = await response.json();

    return Number(data.cart?.summary_count ?? 0);
}

export async function expectBlocked(page: Page, ip: string) {
    await expect(page.getByText(`Your IP address ${ip} is not allowed to place orders`).first())
        .toBeVisible({timeout: MESSAGE_TIMEOUT});
    expect(await getCartCount(page), 'Items in the cart').toBe(0);
}

export async function expectAllowed(page: Page) {
    expect(await getCartCount(page), 'Items in the cart').toBeGreaterThan(0);
    await expect(page.getByText(BLOCKED_MESSAGE)).toHaveCount(0);
}

/**
 * Find the client IP that Magento detects, by blocking every IP and reading it from the message
 */
export async function detectClientIp(page: Page, headers: Record<string, string> = {}): Promise<string> {
    await createRule(page, '0.0.0.0/0, ::/0');
    try {
        await addToCart(page, headers);
        const message = page.getByText(BLOCKED_MESSAGE).first();
        await expect(message, 'Message with the detected IP').toBeVisible({timeout: MESSAGE_TIMEOUT});
        const ip = (await message.innerText()).match(BLOCKED_MESSAGE)?.[1];
        expect(ip, 'Detected client IP').toBeTruthy();

        return ip!;
    } finally {
        await deleteAllRules(page);
    }
}

async function rest(page: Page, path: string, data: Record<string, any> = {}) {
    return page.request.post('/rest/default/V1/' + path, {data});
}

async function restOk(page: Page, path: string, data: Record<string, any> = {}) {
    const response = await rest(page, path, data);
    const body = await response.text();
    expect(response.ok(), `REST ${path} failed: ${body.slice(0, 500)}`).toBeTruthy();

    return JSON.parse(body);
}

/**
 * Prepare a guest cart via the REST API that is ready to be ordered with flat rate and check / money order
 */
export async function createGuestCart(page: Page): Promise<string> {
    const cartId = await restOk(page, 'guest-carts');
    await restOk(page, `guest-carts/${cartId}/items`, {cartItem: {sku: SKU, qty: 1, quote_id: cartId}});
    await restOk(page, `guest-carts/${cartId}/shipping-information`, {
        addressInformation: {
            shipping_address: address,
            billing_address: address,
            shipping_carrier_code: 'flatrate',
            shipping_method_code: 'flatrate',
        },
    });

    return cartId;
}

export async function placeGuestOrder(page: Page, cartId: string) {
    return rest(page, `guest-carts/${cartId}/payment-information`, {
        email: address.email,
        paymentMethod: {method: 'checkmo'},
        billingAddress: address,
    });
}
