import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

/**
 * The block styles `assets/js/editor.js` takes away (UAMS-Web/uams-2020#936).
 *
 * The script is run in a vm context with a `wp` stub whose `domReady` runs its callback at once and whose
 * `blocks` and `plugins` record each call.
 */
const source = readFileSync( fileURLToPath( new URL( '../../assets/js/editor.js', import.meta.url ) ), 'utf8' );

function run() {
	const calls = { types: [], styles: [], plugins: [] };
	const wp = {
		domReady: ( callback ) => callback(),
		blocks: {
			unregisterBlockType: ( name ) => calls.types.push( name ),
			unregisterBlockStyle: ( ...args ) => calls.styles.push( JSON.parse( JSON.stringify( args ) ) ),
		},
		plugins: { unregisterPlugin: ( name ) => calls.plugins.push( name ) },
	};
	vm.runInNewContext( source, { wp } );
	return calls;
}

test( 'removes the Default and Rounded styles of the Image block', () => {
	assert.deepEqual( run().styles, [ [ 'core/image', [ 'default', 'rounded' ] ] ] );
} );

test( 'leaves the styles of every other block alone', () => {
	assert.ok( run().styles.every( ( [ name ] ) => name === 'core/image' ) );
} );

test( 'still unregisters the blocks it did before', () => {
	const calls = run();
	assert.ok( calls.types.includes( 'core/cover' ) );
	assert.deepEqual( calls.plugins, [ 'genesis-sidebar' ] );
} );
