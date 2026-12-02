const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync(__dirname + '/../public/assets/js/app.js', 'utf8');
const placementMatch = source.match(/function placeSelectedCard\(list, card\) \{[\s\S]*?\n  \}/);
if (!placementMatch) throw new Error('The responsive map-selection placement helper is missing.');

const scrolls = [];
let focused = false;
const context = {
  document: {
    querySelector(selector) {
      return selector === '.site-header' ? {getBoundingClientRect: () => ({height: 64})} : null;
    },
  },
  window: {
    scrollY: 1000,
    requestAnimationFrame(callback) { callback(); },
    scrollTo(options) { scrolls.push(options); },
  },
  reduceMotion: false,
};
vm.runInNewContext(`${placementMatch[0]}; this.placeSelectedCard = placeSelectedCard;`, context);

const verifyFirstResultPlacement = () => {
  scrolls.length = 0;
  focused = false;
  const card = {
    id: 'selected',
    attributes: {},
    getBoundingClientRect: () => ({top: 300}),
    setAttribute(name, value) { this.attributes[name] = value; },
    focus(options) {
      if (!options?.preventScroll) throw new Error('Selected card focus must not cause a second uncontrolled scroll.');
      focused = true;
    },
  };
  const siblings = [{id: 'first'}, {id: 'second'}, card];
  const list = {
    scrollTop: 240,
    prepend(item) {
      const index = siblings.indexOf(item);
      if (index >= 0) siblings.splice(index, 1);
      siblings.unshift(item);
    },
  };
  const result = context.placeSelectedCard(list, card);
  if (siblings[0] !== card || list.scrollTop !== 0 || result !== 'first-result') {
    throw new Error('Map selection does not place the selected stand first.');
  }
  if (card.attributes.tabindex !== '-1' || !focused || scrolls.length !== 1 || scrolls[0].top !== 1224 || scrolls[0].behavior !== 'smooth') {
    throw new Error('Map selection does not move focus and the page viewport to the selected stand below the sticky header.');
  }
};

verifyFirstResultPlacement();

console.log('PASS map selection places, focuses and scrolls the selected stand into the page viewport');
