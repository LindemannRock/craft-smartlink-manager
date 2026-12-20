/**
 * LindemannRock SmartLink Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

const assert = require('node:assert/strict');

/**
 * In an isolated authenticated Playwright editor, select three distinct links
 * in non-default order. Pass the field wrapper locator, their numeric IDs and
 * a callback that saves, checks stored IDs, then reopens the same field tab.
 * The caller owns the disposable project, user, context and browser.
 */
module.exports = async function checkFieldOrdering(page, field, ids, saveAndReopen) {
    assert.equal(ids.length, 3);
    assert.equal(new Set(ids).size, 3);
    const [first, second, third] = ids;
    const chips = field.locator('.element[data-id]');
    const check = async expected => {
        await field.locator(`li:nth-child(3) .element[data-id="${expected[2]}"]`).waitFor();
        assert.deepEqual(await chips.evaluateAll(items => items.map(item => Number(item.dataset.id))), expected);
        const inputs = field.locator('input[type="hidden"][name$="[]"]');
        assert.deepEqual(await inputs.evaluateAll(items => items.map(item => Number(item.value))), expected);
    };
    const roundTrip = async expected => {
        await check(expected);
        await saveAndReopen(expected);
        await check(expected);
    };

    await roundTrip(ids);
    await chips.first().locator('.action-btn').click();
    await page.locator('[data-move-backward]:visible').click();
    await roundTrip([second, first, third]);

    const handle = chips.first().locator('.move-btn');
    await handle.hover();
    const start = await handle.boundingBox();
    const end = await chips.last().boundingBox();
    assert.ok(start && end);
    await page.mouse.down();
    try {
        await page.mouse.move(start.x + start.width / 2, end.y + end.height - 1, {steps: 28});
    } finally {
        await page.mouse.up();
    }
    await roundTrip([first, third, second]);
    await roundTrip([first, third, second]);
};
