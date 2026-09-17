const { chromium } = require('@playwright/test');
const path = require('path');
const fs = require('fs');

const ARTIFACT_DIR = '/home/syrox/.gemini/antigravity-ide/brain/efb7e3dc-2fcf-448d-a551-cb31df9cd92c';

async function verify() {
  const browser = await chromium.launch();
  const context = await browser.newContext();
  const page = await context.newPage();

  const results = {
    viewports: {},
    overflows: {},
    previewToggle: false,
    editorMinHeight: {},
  };

  const viewports = [
    { name: 'desktop', width: 1440, height: 900 },
    { name: 'tablet', width: 768, height: 1024 },
    { name: 'mobile', width: 390, height: 844 },
    { name: 'narrow_mobile', width: 320, height: 640 },
  ];

  for (const vp of viewports) {
    await page.setViewportSize({ width: vp.width, height: vp.height });
    await page.goto('http://localhost:8080/threads/create', { waitUntil: 'networkidle' });

    // Evaluate horizontal overflow
    const overflow = await page.evaluate(() => {
      const doc = document.documentElement;
      const body = document.body;
      const composer = document.querySelector('.thread-composer');
      const form = document.querySelector('#threadForm');
      return {
        docScrollWidth: doc.scrollWidth,
        docClientWidth: doc.clientWidth,
        bodyScrollWidth: body.scrollWidth,
        bodyClientWidth: body.clientWidth,
        composerWidth: composer ? composer.getBoundingClientRect().width : 0,
        hasHorizontalScroll: doc.scrollWidth > doc.clientWidth || body.scrollWidth > body.clientWidth,
      };
    });

    // Evaluate editor height
    const editorHeight = await page.evaluate(() => {
      const editor = document.querySelector('#editorVisual');
      return editor ? editor.getBoundingClientRect().height : 0;
    });

    results.overflows[vp.name] = overflow;
    results.editorMinHeight[vp.name] = editorHeight;

    // Test preview toggle at 1440px
    if (vp.width === 1440) {
      const previewBefore = await page.evaluate(() => {
        const p = document.querySelector('#threadPreviewPanel');
        const b = document.querySelector('#btnTogglePreview');
        return {
          panelHidden: p.classList.contains('hidden'),
          ariaExpanded: b.getAttribute('aria-expanded'),
        };
      });

      await page.click('#btnTogglePreview');
      await page.waitForTimeout(200);

      const previewAfter = await page.evaluate(() => {
        const p = document.querySelector('#threadPreviewPanel');
        const b = document.querySelector('#btnTogglePreview');
        return {
          panelHidden: p.classList.contains('hidden'),
          ariaExpanded: b.getAttribute('aria-expanded'),
        };
      });

      results.previewToggle = { previewBefore, previewAfter };

      const screenshotPath = path.join(ARTIFACT_DIR, `thread_composer_${vp.width}.png`);
      await page.screenshot({ path: screenshotPath, fullPage: false });
    } else {
      const screenshotPath = path.join(ARTIFACT_DIR, `thread_composer_${vp.width}.png`);
      await page.screenshot({ path: screenshotPath, fullPage: false });
    }
  }

  // Also test edit view with existing thread ID 441
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto('http://localhost:8080/threads/441/edit', { waitUntil: 'networkidle' });
  const editPage = await page.evaluate(() => {
    const form = document.querySelector('#threadEditForm');
    const breadcrumb = document.querySelector('.breadcrumb-bar');
    const titleVal = document.querySelector('#inputTitle')?.value;
    const submitBtn = form?.querySelector('button[type="submit"]')?.innerText.trim();
    return {
      hasEditForm: !!form,
      titleVal,
      submitBtn,
      breadcrumbText: breadcrumb ? breadcrumb.innerText.replace(/\s+/g, ' ').trim() : '',
    };
  });
  results.editPage = editPage;
  await page.screenshot({ path: path.join(ARTIFACT_DIR, 'thread_composer_edit_1440.png'), fullPage: false });

  // Test German language (?lang=de)
  await page.goto('http://localhost:8080/threads/create?lang=de', { waitUntil: 'networkidle' });
  const germanTexts = await page.evaluate(() => {
    const title = document.querySelector('.thread-composer__title')?.innerText.trim();
    const cancelBtn = document.querySelector('.thread-composer__btn--cancel')?.innerText.trim();
    const previewBtn = document.querySelector('#btnTogglePreviewText')?.innerText.trim();
    const submitBtn = document.querySelector('.thread-composer__btn--submit')?.innerText.trim();
    return { title, cancelBtn, previewBtn, submitBtn };
  });
  results.germanTexts = germanTexts;

  await browser.close();
  console.log(JSON.stringify(results, null, 2));
}

verify().catch((err) => {
  console.error(err);
  process.exit(1);
});
