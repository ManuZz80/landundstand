const test = require('node:test');
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const profiles = require('../eas.json').build;

for (const [profile, expected] of [['staging', 'staging.landundstand.de'], ['preview', 'www.landundstand.de'], ['production', 'www.landundstand.de']]) {
  test(profile + ' binds native links, website and API to the requested backend', () => {
    const env = { ...process.env, ...profiles[profile].env };
    const source = "process.stdout.write(JSON.stringify(require('./src/data/environment')))";
    const config = JSON.parse(execFileSync(process.execPath, ['-e', source], { cwd: __dirname + '/..', env }));
    assert.equal(config.site, 'https://' + expected);
    assert.equal(config.api, config.site);
    assert.deepEqual(config.hosts, profile === 'staging' ? [expected] : [expected, 'landundstand.de']);
    assert.equal(config.storageSuffix.length > 0, profile === 'staging');
  });
}
