import { expect, test } from '@playwright/test';
import { SET, extensions, logEntries, logSize, login, watchConsole } from './helpers';

// Smoke tests for the external plugins of the set in tests/extensions/extensions.json,
// against its example pages from tests/extensions/data/<set>. Needs DOKUWIKI_EXTENSIONS=<set>.
test.skip(!SET, 'needs DOKUWIKI_EXTENSIONS');

// What a plugin's example page must contain. Plugins without syntax are checked otherwise.
const rendered: Record<string, string> = {
    acmenu: '.acmenu ul.idx a',
    addnewpage: 'form[name="addnewpage"]',
    backlinks: '.idx a[data-wiki-id="extensions:backlinks"]',
    blockquote: '.blockquote-plugin',
    box: 'div.box',
    bureaucracy: 'form.bureaucracy__plugin input.required',
    button: '.plugin_button',
    cellbg: 'td[style*="--plugin-cellbg"]',
    cloud: 'div.cloud a',
    columns: '.columns-plugin',
    copy2clipboard: '.cp2clipcont button',
    copycode: 'pre.enabled-copycode',
    diagrams: 'object.diagrams-svg[data^="/lib/"]',
    dir: 'div.level1 table',
    discussion: '#comment_wrapper .comment_form',
    drawio: 'img[alt="extensions:diagram.png"]', // src turns into a placeholder, there is no diagram yet
    dw2pdf: '.dw2pdf-landscape',
    filelist: 'table.inline a[href*="filelist/file.php"]',
    folded: '.folded',
    gallery: '.plugin-gallery .gallery-image',
    hidden: '.hiddenGlobal',
    include: '.plugin_include_content .plugin_note',
    indexmenu: '.dtree a[href*="extensions"]', // built by its JavaScript
    mathjax: '.MathJax_CHTML', // MathJax 2.7 from the CDN, the plugin's default
    menu: '.menuitem',
    mermaid: '.mermaid svg',
    navi: '.plugin__navi a',
    note: '.plugin_note',
    nspages: '.nspagesul a',
    numberof: '.li:text-matches("Pages: [1-9]")',
    orphanswanted: 'div.level1 table.inline',
    pagehere: '.plugin_pagehere',
    pagelist: 'table.pagelist',
    popupviewer: 'a.popupviewer',
    pagequery: '.pagequery a[href*="extensions"]',
    redirect: '#redirect_target', // tests/extensions/conf/redirect.conf
    s5: 'a[href*="do=export_s5"]',
    statdisplay: 'table.inline',
    svgembed: 'object[data*="circle.svg"]',
    tag: 'div.tags a + a, .plgn__pglist a',
    templater: '.templater strong:text-is("Ada Lovelace")',
    todo: '.todo .todocheckbox',
    wrap: '.plugin_wrap',
    yearbox: '.yr-header',
};

// Plugins that only add JavaScript: a string from their script that js.php must serve.
const scripts: Record<string, string> = {
    dropfiles: 'dropfiles',
    edittable: 'edittable',
    shortcutkey: 'key_nsrandom',
};

// Plugins that only add to the HTML head.
const head: Record<string, string> = {
    semantic: 'script[type="application/ld+json"]',
};

// Editors: they open the example page, get a word typed at its end and save it.
const editors: Record<string, { start: string; input: string; output: string; save: string }> = {
    moaieditor: {
        start: '#moaied-start-button',
        input: '#wiki__text',
        output: '#moaied__preview_content', // the live preview
        save: '#moaied__btn_save',
    },
    prosemirror: {
        start: 'button.plugin_prosemirror_useWYSIWYG',
        input: '#prosemirror__editor .ProseMirror',
        output: '#prosemirror__editor .ProseMirror',
        save: '#edbtn__save',
    },
};

// Admin pages: page name => what the plugin puts on it. They are only opened, nothing is submitted.
const admin: Record<string, Record<string, string>> = {
    advanced: {
        advanced_config: '#plugin_advanced_config',
        advanced_export: '#plugin_advanced_export',
        advanced_import: '#plugin_advanced_export', // sic
    },
    loadskin: { loadskin: '#plugin__loadskin' },
    move: { move_main: '.plugin_move_form, #plugin_move__progress' }, // progress while deeper.spec.ts moves pages
    redirect: { redirect: 'textarea[name="redirdata"]' },
    searchindex: { searchindex: '#plugin__searchindex' },
    searchstats: { searchstats: '.plugin_searchstats_chart' },
    upgrade: { upgrade: '#plugin__upgrade' },
};

// Raw syntax that must not survive rendering.
const RAW =
    /<\/?(box|note|WRAP|wrap|todo|columns|newcolumn|blockquote|nspages|pagelist|hidden|menu|acmenu|mermaid|diagram|alert|panel)[\s>|]|~~[A-Z]+[^~]*~~|\{\{(NEWPAGE|NUMBEROF|indexmenu>|template>|tag>|topic>|gallery>|page>|navi>|pagehere|pagequery>|filelist>|backlinks>|yearbox>|statdisplay>|drawio>)/;

for (const ext of extensions.filter((e) => e.type === 'plugin')) {
    test(`plugin ${ext.name}`, async ({ page, request }) => {
        const { name } = ext;
        expect(
            [rendered, scripts, head, editors, admin].some((checks) => name in checks) || name === 'mcp',
            `${name} has no check, add one to smoke.spec.ts`,
        ).toBe(true);

        const known = ext.errors ?? [];
        expect(known.length > 0, 'errors in extensions.json belong to status broken').toBe(ext.status === 'broken');
        const logStart = logSize('error');
        const consoleErrors = watchConsole(page);
        const problems: string[] = [];
        const expectOutput = async (selector: string) => {
            await expect(page.locator(`div.page ${selector}`).first())
                .toBeAttached()
                .catch(() => problems.push(`missing output: ${selector}`));
        };
        // the log is shared with all tests, only the entries since the start can come from this one
        const found = (since: number) => [
            ...new Set([
                ...problems,
                ...consoleErrors.map((e) => `console: ${e}`),
                ...logEntries('error', `lib/plugins/${name}/`, true, since).map((e) => `error log: ${e}`),
            ]),
        ];
        const goneErrors = () => known.filter((k) => !found(logStart).some((p) => p.includes(k)));

        if (name === 'copy2clipboard') {
            // wiki-e2e is plain http, where browsers offer no navigator.clipboard
            await page.addInitScript(() =>
                Object.defineProperty(navigator, 'clipboard', { value: { writeText: async () => {} } }),
            );
        }
        if (name in rendered) {
            await page.goto(`/doku.php?id=extensions:${name}`);
            await expectOutput(rendered[name]);
            const raw = (await page.locator('div.page').allInnerTexts()).join('\n').match(RAW);
            if (raw) {
                problems.push(`raw syntax: ${raw[0]}`);
            }
            if (name === 'dw2pdf') {
                const pdf = await request.get(`/doku.php?id=extensions:dw2pdf&do=export_pdf`);
                const type = pdf.headers()['content-type'];
                if (type !== 'application/pdf') {
                    problems.push(`PDF export has type ${type}`);
                }
            }
            if (name === 'diagrams' || name === 'templater') {
                // their known error comes from the instructions cached by the indexer, a purge must get rid of it
                await page.goto(`/doku.php?id=extensions:${name}&purge=true`);
                await expect(page.locator(`div.page ${rendered[name]}`).first())
                    .toBeAttached()
                    .catch(() => problems.push('no output even after a purge'));
            }
            if (goneErrors().length) {
                // Another test or the indexer may have filled the cache and got the errors. Only when needed,
                // because a purge also hides errors that come from the instructions the indexer cached.
                await page.goto(`/doku.php?id=extensions:${name}&purge=true`);
            }
        }
        if (name in scripts) {
            const js = await (await request.get('/lib/exe/js.php')).text();
            if (!js.includes(scripts[name])) {
                problems.push(`missing in js.php: ${scripts[name]}`);
            }
            await login(page);
            await page.goto('/doku.php?id=playground:playground&do=edit');
        }
        if (name in head) {
            await page.goto(`/doku.php?id=extensions:${name}`);
            await expect(page.locator(`head ${head[name]}`))
                .toBeAttached()
                .catch(() => problems.push(`missing in head: ${head[name]}`));
        }
        if (name in editors) {
            const { start, input, output, save } = editors[name];
            const elements = ['strong', 'li', 'td', 'a[href*="start"]'];
            const word = `typed${Date.now()}`;
            await login(page);
            await page.goto(`/doku.php?id=extensions:${name}&do=edit`);
            await page.locator(start).click();
            for (const element of elements) {
                await expect(page.locator(`${output} ${element}`).first()).toBeAttached();
            }
            await page.locator(input).press('Control+End');
            await page.keyboard.type(` ${word}`);
            await expect(page.locator(output)).toContainText(word);
            await page.locator(save).click();
            await expect(page.locator('#dw__editform')).toHaveCount(0);
            await expect(page.locator('div.page')).toContainText(word);
            for (const element of elements) {
                await expectOutput(element);
            }
        }
        if (name in admin) {
            // loadskin's known error needs an anonymous visitor, searchstats a search to count
            await page.goto('/doku.php?do=search&q=dokuwiki');
            await login(page);
            for (const [id, selector] of Object.entries(admin[name])) {
                await page.goto(`/doku.php?do=admin&page=${id}`);
                await expectOutput(selector);
            }
        }
        if (name === 'mcp') {
            const res = await request.post('/lib/plugins/mcp/mcp.php', {
                data: { jsonrpc: '2.0', id: 1, method: 'initialize', params: {} },
            });
            const body = await res.text();
            if (res.status() >= 500 || !/"jsonrpc":\s*"2\.0"/.test(body)) {
                problems.push(`initialize answers ${res.status()}: ${body.slice(0, 200)}`);
            }
        }

        const deprecated = logEntries('deprecated', `lib/plugins/${name}/`).length;
        if (deprecated) {
            test.info().annotations.push({ type: 'deprecated', description: `${deprecated} calls` });
        }
        // new problems from the whole log: some only show up while the indexer or another test parses the page
        const newProblems = found(0).filter((p) => !known.some((k) => p.includes(k)));
        expect.soft(newProblems, `new problem in ${name}`).toEqual([]);
        expect.soft(goneErrors(), `known error of ${name} is gone, update extensions.json`).toEqual([]);
    });
}

test('every admin page loads', async ({ page }) => {
    const errors = watchConsole(page);
    const logStart = logSize('error');
    await login(page);
    await page.goto('/doku.php?do=admin');
    const ids = await page
        .locator('div.page a[href*="page="]')
        .evaluateAll((links) => links.map((a) => new URL((a as HTMLAnchorElement).href).searchParams.get('page')));
    expect(ids).toContain('usermanager');
    for (const id of ids) {
        await page.goto(`/doku.php?do=admin&page=${id}`);
        await expect(page.locator('div.page'), id ?? '').toBeVisible();
    }
    expect(errors, 'console errors').toEqual([]);

    expect([...new Set(logEntries('error', 'lib/plugins/', false, logStart))], 'error log').toEqual([]);
});
