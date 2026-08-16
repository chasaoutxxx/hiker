const puppeteer = require('puppeteer');

(async () => {
  const browser = await puppeteer.launch({
    executablePath: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    headless: true,
    args: ['--no-sandbox', '--disable-gpu']
  });
  const page = await browser.newPage();
  await page.setViewport({ width: 1280, height: 900 });

  for (const url of ['/login', '/register']) {
    await page.goto('http://localhost:8000' + url, { waitUntil: 'networkidle0', timeout: 15000 });
    const info = await page.evaluate(() => {
      const wrapEl = document.querySelector('[class*="max-w-\\[28rem\\]"]');
      if (!wrapEl) return { error: 'NO max-w-[28rem] found' };
      const cs = getComputedStyle(wrapEl);
      const card = wrapEl.querySelector('.bg-white');
      const cardStyle = card ? getComputedStyle(card) : null;
      return {
        wrapWidth: cs.width,
        wrapMaxWidth: cs.maxWidth,
        cardWidth: cardStyle ? cardStyle.width : 'N/A',
        cardVisible: card ? (card.offsetWidth > 50) : false,
        form: document.querySelector('form') ? true : false,
      };
    });
    console.log(`${url}: width=${info.wrapWidth}, maxWidth=${info.wrapMaxWidth}, cardVisible=${info.cardVisible}, form=${info.form}`);
  }

  await browser.close();
})();
