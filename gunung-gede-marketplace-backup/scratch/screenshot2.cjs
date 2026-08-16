const puppeteer = require('puppeteer');
const path = require('path');

(async () => {
  const browser = await puppeteer.launch({
    executablePath: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    headless: true,
    args: ['--no-sandbox', '--disable-gpu']
  });

  // Login page detailed visual check
  const page = await browser.newPage();
  await page.setViewport({ width: 1280, height: 900 });
  await page.goto('http://localhost:8000/login', { waitUntil: 'networkidle0', timeout: 15000 });

  const detailed = await page.evaluate(() => {
    // Get element positions and sizes
    const sections = [
      { name: 'body', el: document.body },
      { name: 'navbar', el: document.querySelector('nav') },
      { name: 'main', el: document.querySelector('main') },
      { name: 'section (gradient)', el: document.querySelector('[class*="min-h-"]') },
      { name: 'card', el: document.querySelector('.bg-white.rounded-3xl') },
      { name: 'card header', el: document.querySelector('[class*="from-teal-600"]') },
      { name: 'card body', el: document.querySelector('.rounded-3xl > div:last-child') },
      { name: 'form', el: document.querySelector('form') },
      { name: 'footer', el: document.querySelector('footer') },
      { name: 'bottom nav', el: document.querySelector('#bottomNav') },
    ];

    return sections.map(s => {
      if (!s.el) return { name: s.name, exists: false };
      const rect = s.el.getBoundingClientRect();
      return {
        name: s.name,
        exists: true,
        visible: rect.width > 0 && rect.height > 0,
        rect: { top: Math.round(rect.top), left: Math.round(rect.left), width: Math.round(rect.width), height: Math.round(rect.height) },
        style: {
          display: getComputedStyle(s.el).display,
          visibility: getComputedStyle(s.el).visibility,
          opacity: getComputedStyle(s.el).opacity,
          overflow: getComputedStyle(s.el).overflow,
          bgColor: getComputedStyle(s.el).backgroundColor,
          color: getComputedStyle(s.el).color,
          zIndex: getComputedStyle(s.el).zIndex,
        }
      };
    });
  });

  console.log('=== Detailed Element Analysis ===');
  detailed.forEach(d => {
    console.log(`\n${d.name}: ${d.exists ? 'EXISTS' : 'MISSING'}`);
    if (d.exists) {
      console.log(`  visible: ${d.visible}, rect: ${JSON.stringify(d.rect)}`);
      console.log(`  display: ${d.style.display}, visibility: ${d.style.visibility}, opacity: ${d.style.opacity}`);
      console.log(`  bg: ${d.style.bgColor}, color: ${d.style.color}`);
    }
  });

  // Check for overlapping elements
  const bodyHeight = document.body.scrollHeight;
  console.log(`\n=== Layout Metrics ===`);
  console.log(`body scrollHeight: ${bodyHeight}px`);
  console.log(`viewport: 1280x900`);

  await browser.close();
})();
