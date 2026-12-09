const { chromium } = require('playwright');
(async () => {
  const b = await chromium.launch(); const p = await b.newPage({ viewport: { width: +process.argv[3] || 1440, height: 900 } });
  await p.goto(process.argv[2] || 'http://127.0.0.1:8765/tmp/mock/home.html', { waitUntil: 'load' }); await p.waitForTimeout(800);
  const r = await p.evaluate(process.argv[4]);
  console.log(typeof r === 'string' ? r : JSON.stringify(r, null, 1));
  await b.close();
})();
