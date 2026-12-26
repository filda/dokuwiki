import { expect, test, type APIRequestContext } from '@playwright/test';
import { SET, logEntries, logSize } from './helpers';

// The mcp plugin is a thin layer over the classes of the remote API, used here the way an AI client does it.
// Only under the default template (see playwright.config.ts); needs DOKUWIKI_EXTENSIONS=primary.
test.skip(SET !== 'primary', 'needs DOKUWIKI_EXTENSIONS=primary');
test.describe.configure({ mode: 'default' }); // one worker, so that the token is created only once

let bearer: Record<string, string>;
test.beforeAll(async ({ request }) => {
    const basic = Buffer.from('testuser:testpass').toString('base64');
    const profile = await request.get('/doku.php?do=profile', { headers: { Authorization: `Basic ${basic}` } });
    const token = (await profile.text()).match(/id="dw__profiletoken".*?<code[^>]*>([^<]+)<\/code>/s)?.[1];
    expect(token, 'token on the profile page').toBeTruthy();
    bearer = { Authorization: `Bearer ${token}` };
});
let logStart: number;
test.beforeEach(() => {
    logStart = logSize('error');
});
test.afterEach(() => {
    expect(logEntries('error', 'lib/plugins/mcp/', true, logStart), 'error log').toEqual([]);
});

const post = (request: APIRequestContext, method: string, params: object, headers = bearer) =>
    request.post('/lib/plugins/mcp/mcp.php', { data: { jsonrpc: '2.0', id: 7, method, params }, headers });

async function rpc(request: APIRequestContext, method: string, params: object = {}, headers = bearer) {
    const res = await post(request, method, params, headers);
    const body = await res.json();
    expect(res.status(), JSON.stringify(body)).toBe(200);
    expect(body).toMatchObject({ jsonrpc: '2.0', id: 7 });
    return body.result;
}

/** Calls a tool that must succeed and returns its text. */
async function tool(request: APIRequestContext, name: string, args: object, headers = bearer): Promise<string> {
    const result = await rpc(request, 'tools/call', { name, arguments: args }, headers);
    expect(result.isError, result.content[0].text).toBe(false);
    return result.content[0].text;
}

test('the token from the profile logs in', async ({ request }) => {
    expect((await rpc(request, 'initialize')).instructions).toContain("authenticated as 'testuser'");
    expect(JSON.parse(await tool(request, 'core_whoAmI', {}))).toMatchObject({ login: 'testuser', isadmin: true });

    const wrong = await rpc(request, 'initialize', {}, { Authorization: 'Bearer wrong' });
    expect(wrong.instructions).toContain('were not accepted');
});

test('tools of the core and of plugins are listed with their parameters', async ({ request }) => {
    type Tool = {
        name: string;
        description: string;
        inputSchema: { properties: Record<string, { type: string }>; required: string[] };
        annotations: { readOnlyHint: boolean };
    };
    const tools: Tool[] = (await rpc(request, 'tools/list')).tools;
    const names = tools.map((t) => t.name);

    expect(names).toEqual(
        expect.arrayContaining(['core_getPage', 'core_searchPages', 'core_saveMedia', 'plugin_acl_listAcls']),
    );
    expect(
        names.filter((n) => /^(wiki|dokuwiki)_/.test(n)),
        'legacy methods',
    ).toEqual([]);

    const save = tools.find((t) => t.name === 'core_savePage');
    expect(save?.description).toContain('Save');
    expect(save?.inputSchema.required).toEqual(['page', 'text']);
    expect(save?.inputSchema.properties).toMatchObject({
        page: { type: 'string' },
        text: { type: 'string' },
        summary: { type: 'string' },
        isminor: { type: 'boolean' },
    });
    expect(save?.annotations.readOnlyHint).toBe(false);
    expect(tools.find((t) => t.name === 'core_getPage')?.annotations.readOnlyHint).toBe(true);
});

test('a page is saved, read, found and shown in the wiki', async ({ page, request }) => {
    const word = `mcpword${Date.now()}`;
    const id = `mcp:${word}`;
    const text = `====== Saved over MCP ======\n\nČeský text s **${word}**.`;

    expect(await tool(request, 'core_savePage', { page: id, text, summary: 'from e2e' })).toBe('1');

    expect(await tool(request, 'core_getPage', { page: id })).toBe(text);
    const hits = JSON.parse(await tool(request, 'core_searchPages', { query: word }));
    expect(hits.map((h: { id: string }) => h.id)).toEqual([id]);
    const history = JSON.parse(await tool(request, 'core_getPageHistory', { page: id }));
    expect(history).toMatchObject([{ author: 'testuser', summary: 'from e2e' }]);

    await page.goto(`/doku.php?id=${id}`);
    await expect(page.getByRole('heading', { name: 'Saved over MCP' })).toBeVisible();
});

test('a failed call tells the reason', async ({ request }) => {
    const missing = await rpc(request, 'tools/call', { name: 'core_getPageInfo', arguments: { page: 'mcp:missing' } });
    expect(missing).toMatchObject({
        isError: true,
        content: [{ text: 'The requested page (revision) does not exist' }],
    });
});

test('without a token, only what everyone may read is available', async ({ request }) => {
    const id = `private:mcp${Date.now()}`;
    await tool(request, 'core_savePage', { page: id, text: 'Secret.' });

    expect(await tool(request, 'core_getPage', { page: 'wiki:syntax' }, {})).toContain('Formatting Syntax');
    for (const [name, args] of [
        ['core_getPage', { page: id }],
        ['core_savePage', { page: id, text: 'Overwritten.' }],
    ] as const) {
        const res = await post(request, 'tools/call', { name, arguments: args }, {});
        expect(res.status(), name).toBe(401);
        expect(res.headers()['www-authenticate'], name).toContain('Bearer');
        expect(await res.text(), name).not.toContain('Secret');
    }

    expect(await tool(request, 'core_getPage', { page: id })).toBe('Secret.');
});
