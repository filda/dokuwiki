import { expect, type Page } from '@playwright/test';
import { readFileSync, readdirSync } from 'node:fs';

const LOG = '/wiki-log'; // data/log of wiki-e2e

/** The extension set wiki-e2e runs with (set in tests/extensions/extensions.json), or '' for none. */
export const SET = process.env.DOKUWIKI_EXTENSIONS === '0' ? '' : (process.env.DOKUWIKI_EXTENSIONS ?? '');

type Extension = { type: string; name: string; set: string; status: string; errors?: string[] };

const list: Extension[] = SET ? JSON.parse(readFileSync('/extensions-tests/extensions.json', 'utf8')) : [];
export const extensions = list.filter((e) => e.set === SET && e.status !== 'skip');

function readLog(dir: string): string[] {
    let files: string[];
    try {
        files = readdirSync(`${LOG}/${dir}`).sort();
    } catch {
        return [];
    }
    return files.flatMap((f) => readFileSync(`${LOG}/${dir}/${f}`, 'utf8').split(/\n(?=\d{4}-\d\d-\d\d )/));
}

/** Number of log entries so far, for the since parameter of logEntries(). */
export const logSize = (dir: string) => readLog(dir).length;

/**
 * Log entries that point into path, as "message in file(line)": the place of the error, or with
 * inStack also any frame of its stack trace (templates are in every stack, plugins are not).
 * Known errors of other plugins are left out, because tag or pagelist render the pages of those.
 * So are requests refused by the remote API, which the mcp plugin logs as errors.
 */
export function logEntries(dir: string, path: string, inStack = true, since = 0): string[] {
    return readLog(dir)
        .slice(since)
        .filter((entry) => (inStack ? entry : entry.split('\n')[0]).includes(path))
        .filter((entry) => !entry.includes('dokuwiki\\Remote\\AccessDeniedException: '))
        .flatMap((entry) => {
            const [, place, message] = entry.split('\n')[0].split('\t');
            const text = `${message} in ${place.replace('/var/www/dokuwiki/', '')}`;
            const source = entry.match(/lib\/plugins\/(\w+)\//)?.[1]; // the innermost plugin
            const known = extensions.find((e) => e.name === source && path !== `lib/plugins/${source}/`)?.errors;
            return known?.some((k) => text.includes(k)) ? [] : [text];
        });
}

export function watchConsole(page: Page): string[] {
    const errors: string[] = [];
    page.on('console', (msg) => msg.type() === 'error' && errors.push(msg.text()));
    page.on('pageerror', (err) => errors.push(`${err.message} ${err.stack?.split('\n')[1]?.trim() ?? ''}`));
    return errors;
}

export async function login(page: Page) {
    await page.goto('/doku.php?do=login');
    await page.locator('input[name="u"]').fill('testuser');
    await page.locator('input[name="p"]').fill('testpass');
    await page.locator('#dw__login button[type="submit"]').click();
    await expect(page.locator('#dw__login')).toHaveCount(0); // the form is gone in every template
}
