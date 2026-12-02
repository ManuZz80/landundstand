const fs = require('node:fs/promises');
const path = require('node:path');
const { withDangerousMod } = require('expo/config-plugins');

// Expo SDK 58's Swift 6.2 compiler workaround for a temporary JSI slot.
// assumeIsolated runs synchronously, so the slot remains inside its allocation's lifetime.
module.exports = config => withDangerousMod(config, ['ios', async config => {
  const packageFile = require.resolve('expo-modules-jsi/package.json', {
    paths: [config.modRequest.projectRoot],
  });
  const { version } = require(packageFile);
  if (version !== '58.0.24') return config;

  const sourceFile = path.join(path.dirname(packageFile),
    'apple/Sources/ExpoModulesJSI/Runtime/Values/JavaScriptObject.swift');
  const source = await fs.readFile(sourceFile, 'utf8');
  const original = 'try runtime._withUnsafeGuaranteedRef { runtime in\n      try JavaScriptActor.assumeIsolated {\n        try encode(JavaScriptValue.Slot(slot), runtime)';
  const compatible = 'let isolatedSlot = UncheckedSendable(slot)\n    try runtime._withUnsafeGuaranteedRef { runtime in\n      try JavaScriptActor.assumeIsolated {\n        try encode(JavaScriptValue.Slot(isolatedSlot.value), runtime)';
  if (source.includes(compatible)) return config;
  if (!source.includes(original)) {
    throw new Error('ExpoModulesJSI 58.0.24 does not match the iOS Swift compatibility patch.');
  }

  await fs.writeFile(sourceFile, source.replace(original, compatible));
  return config;
}]);
