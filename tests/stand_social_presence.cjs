'use strict';

const { chromium } = require('../QA/runtime-playwright-webmcp-2026-10-25/node_modules/playwright');

(async () => {
    const browser = await chromium.launch({ headless: true, channel: 'chrome' });
    try {
        for (const viewport of [{ width: 1280, height: 900, label: 'desktop' }, { width: 390, height: 844, label: 'mobile' }]) {
            const page = await browser.newPage({ viewport });
            page.setDefaultTimeout(8000);
            await page.goto('http://127.0.0.1:8085/stand/markendorfer-honigtankstelle-flaming-nektar-14913', { waitUntil: 'domcontentloaded' });
            const state = await page.evaluate(() => {
                const row = document.querySelector('.stand-social-row');
                const presence = document.querySelector('.stand-social-presence');
                const share = document.querySelector('.stand-share');
                const links = Array.from(presence?.querySelectorAll('a') || []).map(link => ({
                    href: link.href,
                    target: link.target,
                    rel: link.rel,
                    label: link.getAttribute('aria-label'),
                }));
                const rowBox = row?.getBoundingClientRect();
                const presenceBox = presence?.getBoundingClientRect();
                const shareBox = share?.getBoundingClientRect();
                const shareButtons = Array.from(share?.querySelectorAll('.stand-share-button') || []);
                const compactShareButton = shareButtons[0];
                return {
                    links,
                    newsletterText: presence?.querySelector('.stand-share-newsletter-label')?.textContent.trim() || '',
                    shareButtonRows: new Set(shareButtons.map(button => Math.round(button.getBoundingClientRect().top))).size,
                    shareButtonWidth: compactShareButton ? Math.round(compactShareButton.getBoundingClientRect().width) : 0,
                    socialBeforeShare: Boolean(presence && share && (presence.compareDocumentPosition(share) & Node.DOCUMENT_POSITION_FOLLOWING)),
                    sameRowGap: presenceBox && shareBox && Math.abs(presenceBox.top - shareBox.top) < 2 ? shareBox.left - presenceBox.right : null,
                    overflow: !rowBox || rowBox.left < 0 || rowBox.right > innerWidth,
                };
            });
            const expectedLinks = [
                { href: 'https://www.facebook.com/LandUndStand', label: 'Land & Stand auf Facebook besuchen' },
                { href: 'https://www.instagram.com/landundstand.de/', label: 'Land & Stand auf Instagram besuchen' },
                { href: 'http://127.0.0.1:8085/newsletter?source=stand_detail', label: 'Land & Stand Newsletter abonnieren' },
            ];
            const linksValid = state.links.length === expectedLinks.length && state.links.every((link, index) => link.href === expectedLinks[index].href && link.label === expectedLinks[index].label && (index === 2 ? link.target === '' : link.target === '_blank' && link.rel.includes('noopener') && link.rel.includes('noreferrer')));
            if (!linksValid || state.newsletterText !== 'Newsletter' || !state.socialBeforeShare || state.overflow || state.shareButtonRows !== 1 || state.shareButtonWidth !== 44) {
                throw new Error(`${viewport.label}: social presence link is invalid: ${JSON.stringify(state)}`);
            }
            if (viewport.label === 'desktop' && (state.sameRowGap < 30 || state.sameRowGap > 50)) {
                throw new Error(`desktop: spacing between social presence and sharing must be 30-50px: ${JSON.stringify(state)}`);
            }
            await page.close();
        }
        console.log('PASS Land & Stand Facebook, Instagram and newsletter actions are separated from sharing on desktop and mobile');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
