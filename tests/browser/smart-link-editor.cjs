/**
 * LindemannRock SmartLink Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

const assert = require('node:assert/strict');

/**
 * Run in an authenticated, disposable Chromium context with editing permission.
 * Enable the SmartLink SEOmatic integration and its preview sidebar. Save a
 * native Plain Text field (caption) and a populated SEO Settings field (seo)
 * on the SmartLink layout. Use a custom SEO title distinct from the title.
 * Pass the existing variant's editor URL and expected persisted values.
 * Include an editor with only secondary-site access and pass that site's ID.
 * The caller owns the project, browser and user and cleans them in finally.
 */
module.exports = async function checkSmartLinkEditor(page, url, { siteId, title, caption, seoTitle, fallbackUrl }) {
    const verify = async () => {
        const response = await page.goto(url);
        assert.equal(response.status(), 200);
        const preview = page.locator('fieldset').filter({ has: page.locator('legend', { hasText: 'SEO Preview' }) }).last();
        await preview.waitFor({ state: 'visible' });
        assert.ok((await preview.innerText()).includes(seoTitle));
        assert.equal(await page.locator('[name="title"]').first().inputValue(), title);
        assert.equal(await page.locator('[name="fields[caption]"]').first().inputValue(), caption);
        assert.equal(await page.locator('[name="fallbackUrl"]').first().inputValue(), fallbackUrl);
    };

    await verify();
    const expectedSite = siteId == null ? await page.locator('[name="originalSiteId"]').inputValue() : String(siteId);
    for (const resume of [false, true, false]) {
        const submit = resume
            ? page.locator('a.formsubmit[data-redirect]:visible').first()
            : page.locator('button.submit[type=submit]').first();
        if (resume) {
            await page.locator('button.submit.menubtn').first().click();
        }
        const sites = await page.locator('button.submit[type=submit]').first().evaluate(button =>
            new FormData(button.form).getAll('siteId')
        );
        const [response] = await Promise.all([
            page.waitForResponse(r => r.request().isNavigationRequest() && r.request().method() === 'POST'),
            submit.click(),
        ]);
        assert.deepEqual(sites, [expectedSite], 'The form must submit the rendered site exactly once.');
        assert.equal(response.status(), 302, 'An unchanged save should redirect without form errors.');
        await page.waitForURL(new URL(response.headers().location, response.url()).href);
        assert.equal(new URL(page.url()).pathname, resume ? new URL(url, page.url()).pathname : '/admin/smartlink-manager');
        if (resume) {
            assert.equal(await page.locator('[name="originalSiteId"]').inputValue(), expectedSite);
        }
        await verify();
    }
};
