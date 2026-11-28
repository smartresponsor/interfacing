const { test, expect } = require('@playwright/test');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');

const assets = [
  'public/interfacing/design/provider-baseline.css',
  'templates/shell/partial/provider_baseline_style.html.twig',
];

function fixture(mode) {
  const slots = (names) => names.map((name) => {
    const cls = name === 'footer-main'
      ? 'interfacing-shell-body interfacing-footer-panel interfacing-footer-panel--main ant-row'
      : name === 'body' ? 'interfacing-shell-body' : 'interfacing-shell-panel';
    const content = name === 'footer-main'
      ? '<nav class="ant-col ant-col-8">English</nav><form class="ant-col ant-col-8"><select><option>Language</option></select></form>'
      : name === 'body'
        ? '<nav class="interfacing-provider-fallback-grid"><div>Store</div><div>Catalog</div></nav>'
        : name;
    return '<div class="' + cls + '" data-interfacing-shell-slot="' + name + '">' + content + '</div>';
  }).join('');
  const full = mode === 'four-column';
  return '<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"></head>'
    + '<body class="interfacing-provider-body"><div class="interfacing-shell" data-interfacing-shell="host-wide" data-interfacing-shell-mode="' + mode + '">'
    + '<header class="interfacing-shell-top"><div class="interfacing-shell-grid">'
    + slots(full ? ['top-primary','top-secondary','top-main','top-right'] : ['top-primary','top-secondary','top-main'])
    + '</div></header><div class="interfacing-shell-grid">'
    + slots(full ? ['left-primary','left-secondary','body','right-context'] : ['left-primary','left-secondary','body'])
    + '</div><footer class="interfacing-footer"><div class="interfacing-shell-grid interfacing-footer-grid">'
    + slots(full ? ['footer-primary','footer-secondary','footer-main','footer-right'] : ['footer-primary','footer-secondary','footer-main'])
    + '</div></footer></div></body></html>';
}

for (const asset of assets) {
  for (const mode of ['four-column', 'three-column']) {
    test(asset + ' / ' + mode + ' responsive slots', async ({ page }) => {
      const css = readFileSync(resolve(__dirname, '../..', asset), 'utf8');
      await page.setContent(fixture(mode));
      await page.addStyleTag({ content: css });
      for (const width of [320, 360, 390, 430, 600, 960, 1440]) {
        await page.setViewportSize({ width, height: 900 });
        const metrics = await page.evaluate(() => ({
          viewport: document.documentElement.clientWidth,
          documentWidth: document.documentElement.scrollWidth,
          slots: [...document.querySelectorAll('.interfacing-shell-grid > [data-interfacing-shell-slot]')].map(el => {
            const r = el.getBoundingClientRect();
            return { name: el.dataset.interfacingShellSlot, left: r.left, right: r.right, width: r.width };
          }),
        }));
        expect(metrics.documentWidth, 'document overflow at ' + width).toBeLessThanOrEqual(width + 1);
        expect(metrics.viewport).toBe(width);
        if (width <= 960) {
          for (const slot of metrics.slots) {
            expect(slot.width, slot.name + ' width at ' + width).toBeGreaterThanOrEqual(width - 2);
            expect(slot.left).toBeGreaterThanOrEqual(-1);
            expect(slot.right).toBeLessThanOrEqual(width + 1);
          }
        } else {
          const primary = metrics.slots.find(slot => slot.name === 'left-primary');
          expect(primary.width).toBeGreaterThanOrEqual(250);
          expect(primary.width).toBeLessThan(300);
          if (mode === 'four-column') {
            const right = metrics.slots.find(slot => slot.name === 'right-context');
            expect(right.width).toBeGreaterThanOrEqual(270);
            expect(right.left).toBeGreaterThan(primary.right);
          }
        }
      }
    });
  }
}
