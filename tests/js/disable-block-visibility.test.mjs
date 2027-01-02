// Pins the filter that turns the block editor's "hide a block" support off.
//
// Run from the theme root: node --test tests/js/
//
// Node's built-in test runner only. assets/js/disable-block-visibility.js is loaded
// into a vm context with a minimal stand-in for wp.hooks, so no package is installed.

import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import vm from 'node:vm';

const source = readFileSync(new URL('../../assets/js/disable-block-visibility.js', import.meta.url), 'utf8');

/**
 * Load the script and return the filters it registered, as [hook, namespace, callback].
 */
function loadFilters(wp) {
  const context = vm.createContext({ window: { wp } });
  vm.runInContext(source, context);
  return context.window.wp?.registered ?? [];
}

/**
 * Copy a value out of the vm context, whose objects have a different Object prototype.
 */
function plain(value) {
  return JSON.parse(JSON.stringify(value));
}

function fakeWp() {
  const registered = [];
  return {
    registered,
    hooks: {
      addFilter(hook, namespace, callback) {
        registered.push({ hook, namespace, callback });
      },
    },
  };
}

test('registers one filter on blocks.registerBlockType', () => {
  const wp = fakeWp();
  loadFilters(wp);

  assert.equal(wp.registered.length, 1);
  assert.equal(wp.registered[0].hook, 'blocks.registerBlockType');
  assert.equal(wp.registered[0].namespace, 'uams-2020/disable-block-visibility');
});

test('turns the visibility support off and keeps the other supports', () => {
  const wp = fakeWp();
  loadFilters(wp);
  const filter = wp.registered[0].callback;

  const settings = { title: 'Heading', supports: { anchor: true, color: { text: true } } };
  const result = filter(settings, 'core/heading');

  assert.deepEqual(plain(result.supports), { anchor: true, color: { text: true }, visibility: false });
  assert.equal(result.title, 'Heading');
  assert.equal(settings.supports.visibility, undefined, 'the settings passed in are not changed');
});

test('adds the support to a block type that declares none, and overrides an explicit true', () => {
  const wp = fakeWp();
  loadFilters(wp);
  const filter = wp.registered[0].callback;

  assert.deepEqual(plain(filter({ title: 'Plugin block' }, 'vendor/block').supports), { visibility: false });
  assert.deepEqual(plain(filter({ supports: { visibility: true } }, 'vendor/block').supports), { visibility: false });
});

test('does nothing, and does not throw, where wp.hooks is missing', () => {
  assert.doesNotThrow(() => loadFilters(undefined));
  assert.doesNotThrow(() => loadFilters({}));
});
