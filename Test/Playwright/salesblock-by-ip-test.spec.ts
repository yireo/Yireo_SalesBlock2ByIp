import {test, LUMA_THEME} from './lib/salesblock-by-ip';
import {defineSalesBlockByIpTests} from './lib/salesblock-by-ip-tests';

test.use({trace: 'off', video: 'off', screenshot: 'off'});

test.describe('SalesBlock by IP (Luma)', function () {
    defineSalesBlockByIpTests(LUMA_THEME);
});
