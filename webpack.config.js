const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

// Entry names double as output paths under build/, e.g. build/menu-options/index.js.
module.exports = {
	...defaultConfig,
	entry: {
		'menu-options/index': path.resolve( __dirname, 'src/menu-options/index.js' ),
		'featured-menus/index': path.resolve( __dirname, 'src/featured-menus/index.js' ),
		'menu-details/index': path.resolve( __dirname, 'src/menu-details/index.js' ),
	},
};
