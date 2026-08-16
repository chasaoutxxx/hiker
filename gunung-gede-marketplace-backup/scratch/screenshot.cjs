const puppeteer = require('puppeteer');
const path = require('path');

(async () => {
  const browser = await puppeteer.launch({
    executablePath: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    headless: true,
    args: ['--no-sandbox', '--disable-gpu']
  });
  const page = await browser.newPage();
  await page.setViewport({ width: 1280, height: 900 });

  // Login page
  await page.goto('http://localhost:8000/login', { waitUntil: 'networkidle0', timeout: 15000 });
  await page.screenshot({ path: path.join(__dirname, 'screenshot_login.png'), fullPage: true });

  // Register page
  await page.goto('http://localhost:8000/register', { waitUntil: 'networkidle0', timeout: 15000 });
  await page.screenshot({ path: path.join(__dirname, 'screenshot_register.png'), fullPage: true });

  // Check computed styles
  const loginInfo = await page.evaluate(() => {
    const main = document.querySelector('main');
    const section = document.querySelector('.min-h-\\[calc\\(100vh-4rem\\)\\]');
    const card = document.querySelector('.bg-white.rounded-3xl');
    return {
      bodyBg: getComputedStyle(document.body).backgroundColor,
      bodyColor: getComputedStyle(document.body).color,
      bodyHeight: document.body.scrollHeight,
      viewportHeight: window.innerHeight,
      mainDisplay: main ? getComputedStyle(main).display : 'no main',
      sectionDisplay: section ? getComputedStyle(section).display : 'no section',
      sectionBg: section ? getComputedStyle(section).backgroundImage : 'N/A',
      cardDisplay: card ? getComputedStyle(card).display : 'no card',
      cardBg: card ? getComputedStyle(card).backgroundColor : 'N/A',
      errors: document.querySelectorAll('.text-rose-600'),
      form: document.querySelector('form') ? 'exists' : 'missing'
    };
  });
  console.log('Login page info:');
  console.log(JSON.stringify(loginInfo, null, 2));

  await browser.close();
})();
