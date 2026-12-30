import {expect, Page} from '@playwright/test';
import {execFileSync} from 'node:child_process';

export const adminPath = process.env.MAGENTO_BACKEND_FRONTNAME || process.env.ADMIN_PATH || 'admin';

export type AdminCredentials = {username: string, password: string};

export async function adminLogin(page: Page, credentials: AdminCredentials): Promise<void> {
    const {username, password} = credentials;
    await page.context().route(/\/\/(assets\.adobedtm\.com|[\w.-]+\.aptrinsic\.com)\//, route => route.abort());
    await page.goto(`/${adminPath}/`);
    await page.locator('input[name="login[username]"]').fill(username);
    await page.locator('input[name="login[password]"]').fill(password);
    await page.getByRole('button', {name: /sign in/i}).click();
    await expect(page.locator('input[name="login[username]"]')).toHaveCount(0);
    await expect(page.locator('.page-header')).toBeVisible();
}

export function magento(...args: string[]): string {
    const root = process.env.MAGENTO_ROOT || '/tmp/magento';
    const phpContainer = process.env.PHP_CONTAINER;
    return (phpContainer
        ? execFileSync('docker', ['exec', '-u', 'root', '-w', root, phpContainer, ...args], {encoding: 'utf8'})
        : execFileSync(args[0], args.slice(1), {cwd: root, encoding: 'utf8'})
    ).trimEnd();
}

const sqlScript = `
$db = (require 'app/etc/env.php')['db'];
$config = $db['connection']['default'];
$host = explode(':', $config['host'], 2);
$dsn = 'mysql:host='.$host[0].(isset($host[1]) ? ';port='.$host[1] : '').';dbname='.$config['dbname'].';charset=utf8mb4';
$connection = new PDO($dsn, $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$statement = $connection->query($argv[1]);
if ($statement->columnCount() > 0) {
    foreach ($statement->fetchAll(PDO::FETCH_NUM) as $row) {
        echo implode("\\t", array_map(static fn ($value) => $value ?? 'NULL', $row)), PHP_EOL;
    }
}
`;

export function sql(query: string): string {
    return magento('php', '-r', sqlScript, query);
}

export function sqlValue(value: string): string {
    return `CONVERT(0x${Buffer.from(value, 'utf8').toString('hex')} USING utf8mb4)`;
}

export function entityId(value: string): string {
    if (!/^[1-9]\d*$/.test(value)) {
        throw new Error(`Invalid fixture entity identifier: ${value}`);
    }
    return value;
}

export async function gotoMenuLink(page: Page, routePart: string): Promise<void> {
    const href = await page.locator(`a[href*="/${routePart}"]`).first().getAttribute('href');
    expect(href).toBeTruthy();
    await page.goto(href!);
}
