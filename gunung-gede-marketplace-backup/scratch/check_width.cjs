const puppeteer = require('puppeteer');

(async () => {
  const browser = await puppeteer.launch({
    executablePath: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    headless: true,
    args: ['--no-sandbox', '--disable-gpu']
  });
  const page = await browser.newPage();
  await page.setViewport({ width: 1280, height: 900 });
  await page.goto('http://localhost:8000/login', { waitUntil: 'networkidle0', timeout: 15000 });

  const info = await page.evaluate(() => {
    const wrap = document.querySelector('.max-w-md');
    if (!wrap) return 'NO .max-w-md FOUND';
    const cs = getComputedStyle(wrap);
    const parent = document.querySelector('.min-h-\\[calc\\(100vh-4rem\\)\\]');
    return {
      wrapTag: wrap.tagName,
      wrapClasses: wrap.className,
      maxWidth: cs.maxWidth,
      width: cs.width,
      parentWidth: parent ? getComputedStyle(parent).width : 'N/A',
      boxSizing: cs.boxSizing,
      display: cs.display,
      padding: cs.padding,
      margin: cs.margin,
    };
  });
  console.log(JSON.stringify(info, null, 2));
  await browser.close();
})();
