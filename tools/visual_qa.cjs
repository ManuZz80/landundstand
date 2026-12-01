const { chromium } = require('C:/Users/manue/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const path = require('path');
const fs = require('fs');

(async () => {
  const browser = await chromium.launch({headless: true, executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe'});
  const out = path.resolve('tmp/visual-qa');
  fs.mkdirSync(out, {recursive: true});
  const checks = [];
  for (const width of [1440, 1280, 390]) {
    const page = await browser.newPage({viewport: {width, height: width === 390 ? 844 : 1000}, deviceScaleFactor: 1});
    await page.goto('http://localhost:8085/?q=15936&radius=20', {waitUntil: 'networkidle'});
    await page.waitForFunction(() => !document.querySelector('#result-count')?.textContent.includes('geladen'));
    const state = await page.evaluate(() => {
      const column = document.querySelector('[data-ad-column]');
      const map = document.querySelector('.map-card');
      const columnBox = column?.getBoundingClientRect();
      const mapBox = map?.getBoundingClientRect();
      return {
        slots: document.querySelectorAll('.ad-slot--desktop').length,
        display: column ? getComputedStyle(column).display : 'absent',
        overlap: Boolean(columnBox && mapBox && columnBox.left < mapBox.right && columnBox.right > mapBox.left),
        adsLoader: Boolean(document.querySelector('script[src^="/assets/js/ads.js"]')),
        adminFooterLink: Boolean(document.querySelector('footer a[href="/admin/login"]')),
      };
    });
    await page.screenshot({path: path.join(out, `home-${width}.png`), fullPage: true});
    checks.push({width, ...state});
    await page.close();
  }
  const mobile = await browser.newPage({viewport: {width: 390, height: 844}});
  await mobile.goto('http://localhost:8085/markenmaterial', {waitUntil: 'networkidle'});
  const materialColumns = await mobile.locator('.material-grid').evaluate(element => getComputedStyle(element).gridTemplateColumns);
  await mobile.screenshot({path: path.join(out, 'materials-390.png'), fullPage: true});
  await mobile.close();
  await browser.close();
  const wide = checks.find(check => check.width === 1440);
  const medium = checks.find(check => check.width === 1280);
  const narrow = checks.find(check => check.width === 390);
  const manualDesktopValid = wide && wide.slots === 2 && wide.display !== 'none' && !wide.overlap;
  const autoRailsValid = wide && wide.slots === 0 && wide.display === 'absent' && wide.adsLoader;
  if (!manualDesktopValid && !autoRailsValid) throw new Error('Desktop ad layout failed.');
  if (!medium || !['none', 'absent'].includes(medium.display) || !narrow || !['none', 'absent'].includes(narrow.display)) throw new Error('Narrow ad suppression failed.');
  if (checks.some(check => check.adminFooterLink)) throw new Error('Admin footer link returned.');
  if (materialColumns.trim().split(/\s+/).length !== 1) throw new Error('Mobile material grid did not collapse.');
  console.log('VISUAL_QA=PASS');
})();
