const { chromium } = require('C:/Users/manue/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const path = require('path');

(async () => {
  const browser = await chromium.launch({ headless: true, executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe' });
  const page = await browser.newPage();
  await page.setContent(`
    <input id="admin-invitation-url" value="https://example.invalid/invitation" readonly>
    <button type="button" data-copy-admin-invitation data-copy-target="admin-invitation-url">Link kopieren</button>
    <span data-copy-admin-invitation-status></span>
    <form id="delete-form"><button type="submit" data-delete-administrator>Endgültig löschen</button></form>
  `);
  await page.evaluate(() => {
    window.__deleteSubmits = 0;
    window.__allowDelete = false;
    window.confirm = () => window.__allowDelete;
    document.querySelector('#delete-form').addEventListener('submit', (event) => { event.preventDefault(); window.__deleteSubmits++; });
  });
  await page.addScriptTag({ path: path.resolve(__dirname, '../public/assets/js/admin-invitation.js') });
  await page.getByRole('button', { name: 'Link kopieren' }).click();
  const copyStatus = await page.locator('[data-copy-admin-invitation-status]').textContent();
  await page.getByRole('button', { name: 'Endgültig löschen' }).click();
  const blockedSubmits = await page.evaluate(() => window.__deleteSubmits);
  await page.evaluate(() => { window.__allowDelete = true; });
  await page.getByRole('button', { name: 'Endgültig löschen' }).click();
  const allowedSubmits = await page.evaluate(() => window.__deleteSubmits);
  await browser.close();
  if (!copyStatus || blockedSubmits !== 0 || allowedSubmits !== 1) throw new Error(JSON.stringify({ copyStatus, blockedSubmits, allowedSubmits }));
  console.log('ADMIN_ACCOUNTS_UI_QA=PASS');
})().catch((error) => {
  console.error('ADMIN_ACCOUNTS_UI_QA=FAIL', error.message);
  process.exit(1);
});
