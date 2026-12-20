/**
 * LindemannRock SmartLink Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

const assert = require('node:assert/strict');

/**
 * In an isolated Playwright editor, pass the empty Link field's visible add
 * button and eligible IDs in default order (postDate DESC, id DESC). Include
 * tied dates, unavailable controls and >100 eligible links to test paging.
 * Run separately from Node tooling inside the disposable Craft project.
 * Use a fresh Chromium context and fixture user, a SmartLink layout with
 * a Link field (handle cta, only smartLink, all sources), and no saved sort.
 * Seed through SmartLinksService, then write expected.json in the project
 * directory from SmartLink::find()->siteId($siteId)->status('enabled')
 *     ->orderBy(['smartlinkmanager.postDate' => SORT_DESC, 'elements.id' => SORT_DESC])->ids().
 * After opening that editor's field tab in the authenticated page, call:
 *
 *   await checkNativeLinkSelection(page, page.locator('#fields-cta .btn.add'),
 *       siteId, JSON.parse(require('node:fs').readFileSync('expected.json')));
 *
 * Leaves the chooser open for selection and save checks. Close the isolated
 * context and browser in finally before the fixture runner removes its project.
 */
module.exports = async function checkNativeLinkSelection(page, addButton, siteId, expectedIds) {
    assert.ok(expectedIds.length > 0);
    const modal = page.locator('.modal:visible').last();
    const rows = modal.locator('tr[data-id]');
    let ids = [];
    do {
        const action = ids.length ? 'get-more-elements' : 'get-elements';
        const [response] = await Promise.all([
            page.waitForResponse(response => {
                if (!decodeURIComponent(response.url()).includes('element-indexes/' + action)) {
                    return false;
                }
                return response.request().postDataJSON().elementType === 'lindemannrock\\smartlinkmanager\\elements\\SmartLink';
            }),
            ids.length ? rows.last().scrollIntoViewIfNeeded() : addButton.click(),
        ]);

        assert.equal(response.status(), 200);
        const {context, baseCriteria, criteria, source} = response.request().postDataJSON();
        assert.equal(context, 'modal');
        assert.equal(Number(baseCriteria.siteId), siteId);
        assert.equal(baseCriteria.status, 'enabled');
        assert.equal(source, '*');
        assert.equal(criteria.offset, ids.length);
        assert.equal(criteria.limit, 100);

        const end = Math.min(ids.length + criteria.limit, expectedIds.length);
        await rows.nth(end - 1).waitFor();
        ids = await rows.evaluateAll(rows => rows.map(row => Number(row.dataset.id)));
        assert.equal(new Set(ids).size, ids.length);
        assert.deepEqual(ids, expectedIds.slice(0, end));
    } while (ids.length < expectedIds.length);

    const ascending = (a, b) => a - b;
    assert.deepEqual([...ids].sort(ascending), [...expectedIds].sort(ascending));
    assert.equal(await modal.locator('.footer').count(), 1);
    assert.equal(await modal.locator(':scope > .footer .submit:visible').count(), 1);
    assert.equal(await modal.locator('.element-index > .footer').count(), 0);
};
