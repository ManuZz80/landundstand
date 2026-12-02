'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('public/assets/js/stand-detail.js', 'utf8');
for (const initialHash of ['', '#folgen', '#stand-review-form', '#erfahrungen']) {
    const follow = {open: false}, review = {open: false};
    const targets = {
        '#folgen': {closest:()=>follow, getBoundingClientRect:()=>({top:800})},
        '#stand-review-form': {closest:()=>review, getBoundingClientRect:()=>({top:1000})},
        '#erfahrungen': {closest:()=>review, getBoundingClientRect:()=>({top:900})},
    };
    const events = {}, scrolls = [];
    const location = {hash:initialHash};
    vm.runInNewContext(source, {
        location, requestAnimationFrame: callback=>callback(),
        document: {querySelector: selector=>selector==='.site-header' ? {getBoundingClientRect:()=>({height:66})} : targets[selector], addEventListener:(name,handler)=>events[name]=handler},
        window: {scrollY:0, scrollTo:options=>scrolls.push(options), addEventListener:(name,handler)=>events[name]=handler},
    });
    assert.equal(follow.open, initialHash==='#folgen');
    assert.equal(review.open, ['#stand-review-form','#erfahrungen'].includes(initialHash));
    for (const hash of Object.keys(targets)) {
        events.click({target:{closest:()=>({getAttribute:()=>hash})}});
        assert.equal(targets[hash].closest().open,true);
        assert.equal(scrolls.at(-1).top, targets[hash].getBoundingClientRect().top-82);
        targets[hash].closest().open=false;
        events.click({target:{closest:()=>({getAttribute:()=>hash})}});
        assert.equal(targets[hash].closest().open,true,'Same hash must reopen manually closed form');
    }
    const count=scrolls.length;
    events.click({target:{closest:()=>({getAttribute:()=>'#stand-published-reviews'})}});
    assert.equal(scrolls.length,count,'Unrelated anchors must keep native navigation');
    review.open=false; location.hash='#stand-review-form'; events.hashchange(); assert.equal(review.open,true);
}
console.log('PASS disclosure defaults, direct anchors, repeated clicks, hash changes and header offset');
