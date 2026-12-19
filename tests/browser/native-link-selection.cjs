/**
 * LindemannRock SmartLink Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

const assert = require('node:assert/strict');

/**
 * Pass an isolated Playwright editor page, the empty native Link field's
 * visible add button and the expected IDs for a mixed, single-page fixture.
 * Include unavailable controls so a missing status cannot pass by accident.
 * Leaves the chooser open for selection and save checks.
 */
module.exports = async function checkNativeLinkSelection(page, addButton, siteId, expectedIds) {
    const [response] = await Promise.all([
        page.waitForResponse(response => {
            if (!decodeURIComponent(response.url()).includes('element-indexes/get-elements')) {
                return false;
            }
            const body = response.request().postDataJSON();
            return body.context === 'field' && body.elementType === 'lindemannrock\\smartlinkmanager\\elements\\SmartLink';
        }),
        addButton.click(),
    ]);

    assert.equal(response.status(), 200);
    const {baseCriteria} = response.request().postDataJSON();
    const rows = page.locator('.modal:visible').last().locator('tr[data-id]');
    await rows.first().waitFor();
    const ids = await rows.evaluateAll(rows => rows.map(row => Number(row.dataset.id)));
    const ascending = (a, b) => a - b;
    assert.deepEqual(ids.sort(ascending), [...expectedIds].sort(ascending));
    assert.equal(Number(baseCriteria.siteId), siteId);
    assert.equal(baseCriteria.status, 'enabled');
};
