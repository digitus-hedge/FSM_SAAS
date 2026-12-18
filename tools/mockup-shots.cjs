// node tools/mockup-shots.cjs <outDir>   (needs: npm i -D playwright && npx playwright install chromium)
const { chromium } = require('playwright'), fs = require('fs'), path = require('path');
const out = process.argv[2], { pathToFileURL } = require('url');
(async () => {
  const browser = await chromium.launch();
  const runs = [['desktop-light', 1440, 900], ['desktop-dark', 1440, 900], ['mobile-light', 390, 844], ['mobile-dark', 390, 844]];
  for (const [name, w, h] of runs) {
    const page = await browser.newPage({ viewport: { width: w, height: h } });
    await page.goto(pathToFileURL(path.resolve(out, name + '.html')).href);
    await page.waitForTimeout(1000);
    const dom = await page.evaluate(() => document.body.innerHTML.replace(/<script[\s\S]*?<\/script>/g, ''));
    fs.writeFileSync(path.join(out, name + '.dom.html'), dom);
    await page.screenshot({ path: path.join(out, name + '.png'), fullPage: name.startsWith('desktop') });
    await page.close();
  }
  await browser.close();
  console.log('saved DOM and screenshots to', out);
})();
