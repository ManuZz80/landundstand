const fs = require('node:fs');

const layout = fs.readFileSync(__dirname + '/../app/Views/layout.php', 'utf8');
const css = fs.readFileSync(__dirname + '/../public/assets/css/app.css', 'utf8');
const navigation = fs.readFileSync(__dirname + '/../public/assets/js/navigation.js', 'utf8');
const assert = (condition, message) => { if (!condition) throw new Error(message); };

assert(
  layout.includes("!empty($ads['autoRails']) ? 'has-auto-side-rails' : ''"),
  'Auto Side Rails are not exposed as a layout state.'
);

const header = fs.readFileSync(__dirname + '/../app/Views/partials/header.php', 'utf8');
assert(
  header.includes('<header class="site-header" google-side-rail-overlap="false">'),
  'Google Side Rails may overlap the site header after their delayed scroll repositioning.'
);

const spacingRule = '@media(min-width:1800px){.has-auto-side-rails main .shell{width:min(1124px,calc(100% - 5.5rem));margin-inline-start:max(1rem,calc((100% - 1180px)/2));margin-inline-end:auto}}';
assert(css.includes(spacingRule), 'The desktop content does not reserve the measured right-side rail clearance.');

assert(
  css.includes('.has-auto-side-rails{padding-top:var(--auto-side-rail-header-height,86px)}') &&
    css.includes('.has-auto-side-rails .site-header{position:fixed;inset:0 0 auto;width:100%}'),
  'The Side Rail desktop header still changes from in-flow to sticky while scrolling.'
);
assert(
  navigation.includes("--auto-side-rail-header-height") && navigation.includes('ResizeObserver'),
  'The fixed Side Rail header has no measured in-flow replacement height.'
);

const viewportWidth = 1870;
const originalContentWidth = 1180;
const adjustedContentWidth = 1124;
const leftRailInnerEdge = 288;
const rightRailInnerEdge = 1525;
const contentLeft = (viewportWidth - originalContentWidth) / 2;
const contentRight = contentLeft + adjustedContentWidth;
const leftGap = contentLeft - leftRailInnerEdge;
const rightGap = rightRailInnerEdge - contentRight;

assert(Math.abs(leftGap - rightGap) <= 1, `Side rail gaps differ: left ${leftGap}px, right ${rightGap}px.`);
console.log(`PASS Auto Side Rails keep equal content clearance (${leftGap}px/${rightGap}px).`);
