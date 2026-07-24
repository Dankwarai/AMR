import { test } from '@playwright/test';
test('sidebar scrollable', async ({ page }) => {
  await page.goto('http://localhost/school/login');
  await page.fill('input[name="email"]', 'admin@school.com');
  await page.fill('input[name="password"]', 'Admin@1234');
  await page.click('button[type="submit"]');
  await page.waitForURL('**/dashboard');
  // Scroll sidebar to bottom
  await page.evaluate(() => document.querySelector('.nav-menu')?.scrollTo(0, 9999));
  await page.waitForTimeout(300);
  await page.screenshot({ path: '/tmp/sidebar_scroll.png' });
});
