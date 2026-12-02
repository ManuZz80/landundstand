'use strict';

const fs = require('fs');

const root = '/work';
const home = fs.readFileSync(root + '/app/Views/home.php', 'utf8');
const css = fs.readFileSync(root + '/public/assets/css/home-search.css', 'utf8');
const javascript = fs.readFileSync(root + '/public/assets/js/home.js', 'utf8');

const checks = {
    'mobile actions are integrated in the hero': home.includes('class="home-mobile-social"')
        && (home.match(/data-home-social-menu/g) || []).length === 2,
    'desktop social panel remains available': home.includes('class="home-social-panel"'),
    'follow destinations are preserved': (home.match(/https:\/\/www\.facebook\.com\/LandUndStand/g) || []).length === 2
        && (home.match(/https:\/\/www\.instagram\.com\/landundstand\.de\//g) || []).length === 2
        && (home.match(/\/newsletter\?source=homepage/g) || []).length === 2,
    'all share actions are preserved': (home.match(/data-share-native/g) || []).length === 2
        && (home.match(/data-share-service="(?:wa|fb|pin|tg)"/g) || []).length === 8
        && (home.match(/data-share-copy/g) || []).length === 2,
    'tablet and mobile replace the large panel with compact menus': css.includes('@media (max-width: 850px) {\n    .home-social-panel,\n    .home-intro-detail')
        && css.includes('.home-mobile-social {')
        && css.includes('.home-social-popover {'),
    'search keeps its narrower mobile breakpoint': css.includes('@media (max-width: 700px) {\n\n    .search-panel > p'),
    'search keeps two columns through narrow desktop': css.includes('@media (max-width: 900px) {\n    .search-form {')
        && css.includes('grid-template-columns: minmax(220px, 300px) minmax(270px, 1fr);'),
    'opening one menu closes the other and moves focus': javascript.includes('if (other !== menu) other.open = false;')
        && javascript.includes("menu.querySelector('a, button')?.focus"),
    'escape closes the menu and restores summary focus': javascript.includes("event.key !== 'Escape'")
        && javascript.includes("openMenu.querySelector('summary')?.focus()"),
    'map jump is a plain text link with target, focus and reduced-motion handling': home.includes('class="home-map-jump" href="#stand-karte">… direkt zur Karte</a>')
        && !home.includes('class="button primary home-map-jump"')
        && home.includes('id="stand-karte"')
        && home.includes('id="results-heading" tabindex="-1"')
        && javascript.includes("matchMedia('(prefers-reduced-motion: reduce)')")
        && javascript.includes("history.pushState(null, '', '#stand-karte')"),
};

for (const [name, passed] of Object.entries(checks)) console.log((passed ? 'PASS ' : 'FAIL ') + name);
if (Object.values(checks).some(passed => !passed)) process.exit(1);
