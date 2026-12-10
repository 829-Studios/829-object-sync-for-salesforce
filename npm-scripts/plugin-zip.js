/**
 * Build object-sync-for-salesforce-<version>.zip from the `files` list in package.json.
 *
 * The zip's top folder must be `object-sync-for-salesforce/` so WordPress replaces
 * the installed plugin in place instead of installing a second copy.
 *
 * Uses the system `zip` rather than @wordpress/scripts, whose dependencies conflict
 * with this plugin's older Gulp toolchain.
 *
 * Usage: npm run zip
 */

const fs = require( 'fs' );
const os = require( 'os' );
const path = require( 'path' );
const { execFileSync } = require( 'child_process' );
const pkg = require( '../package.json' );
const ROOT = path.join( __dirname, '..' );
const SLUG = 'object-sync-for-salesforce';
// Source files that ship alongside built output but aren't needed at runtime.
const EXCLUDE = [ 'assets/js/src/*', 'assets/sass/*', '*/.DS_Store' ];

function pluginZip() {
	const zipName = `${ SLUG }-${ pkg.version }.zip`;
	const dest = path.join( ROOT, zipName );
	const stage = fs.mkdtempSync( path.join( os.tmpdir(), `${ SLUG }-` ) );

	// A symlink named after the slug gives the zip its top folder without copying anything.
	fs.symlinkSync( ROOT, path.join( stage, SLUG ) );
	fs.rmSync( dest, { force: true } );

	try {
		const missing = pkg.files.filter(
			( file ) => ! fs.existsSync( path.join( ROOT, file ) )
		);

		if ( missing.length ) {
			throw new Error( `Missing files: ${ missing.join( ', ' ) }` );
		}

		execFileSync(
			'zip',
			[
				'-qr',
				dest,
				...pkg.files.map( ( file ) => `${ SLUG }/${ file }` ),
				'-x',
				...EXCLUDE.map( ( pattern ) => `${ SLUG }/${ pattern }` ),
			],
			{ cwd: stage, stdio: 'inherit' }
		);
	} finally {
		fs.rmSync( stage, { recursive: true, force: true } );
	}

	return zipName;
}

module.exports = pluginZip;

if ( require.main === module ) {
	try {
		console.log( `Built ${ pluginZip() }` );
	} catch ( error ) {
		console.error( `plugin-zip: ${ error.message }` );
		process.exit( 1 );
	}
}
