/**
 * Removes the block editor's control for hiding a block.
 *
 * WordPress 6.9 added the control and 7.0 extended it to single screen sizes. It is
 * the block support `visibility`, on by default for every block type, and the editor
 * checks it before it offers the toolbar button, the options menu entry and the
 * keyboard shortcut.
 *
 * Loaded in the <head> of the block editor so the filter is in place before any block
 * type is registered, as uams-content-transform.js does. The support is turned off in
 * the editor only: the front end reads the same support when it prints a page, so
 * turning it off in PHP would make blocks that are hidden today appear. The setting
 * stored in a block's `metadata` is untouched and is kept when a page is saved.
 */
( function ( wp ) {
	if ( ! wp || ! wp.hooks ) {
		return;
	}

	wp.hooks.addFilter(
		'blocks.registerBlockType',
		'uams-2020/disable-block-visibility',
		function ( settings ) {
			return Object.assign( {}, settings, {
				supports: Object.assign( {}, settings.supports, { visibility: false } ),
			} );
		}
	);
}( window.wp ) );
