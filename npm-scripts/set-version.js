/**
 * Write a version into every place the plugin declares one.
 *
 * The zip's plugin header is what WordPress compares against, so a build whose
 * header doesn't match its release tag gets offered as an update forever.
 *
 * Usage: npm run set-version 2.3.0
 *
 * Named `set-version` rather than `version`, which npm reserves as a lifecycle
 * hook and would run with no arguments.
 */

const fs = require( 'fs' );
const path = require( 'path' );
const ROOT = path.join( __dirname, '..' );
const PACKAGE_FILE = path.join( ROOT, 'package.json' );
// Semver, with an optional dot-separated pre-release suffix.
const VERSION_PATTERN = /^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/;

// Values stop before \r so a file saved with CRLF endings keeps them.
const FILES = {
	'object-sync-for-salesforce.php': [
		[ /^(\s*\*\s*Version:\s*)[^\r\n]*/m, '$1%s' ],
		[ /(define\(\s*'OBJECT_SYNC_SF_VERSION',\s*')[^']*('\s*\))/, '$1%s$2' ],
	],
	'readme.txt': [ [ /^(Stable tag:\s*)[^\r\n]*/m, '$1%s' ] ],
	'README.md': [ [ /^(Stable tag:\s*)[^\r\n]*/m, '$1%s' ] ],
};

function setVersion( version ) {
	if ( ! VERSION_PATTERN.test( version ) ) {
		throw new Error( `Invalid version: ${ version }` );
	}

	Object.entries( FILES ).forEach( ( [ file, replacements ] ) => {
		const filePath = path.join( ROOT, file );
		let contents = fs.readFileSync( filePath, 'utf8' );

		replacements.forEach( ( [ pattern, replacement ] ) => {
			if ( ! pattern.test( contents ) ) {
				throw new Error( `Could not find ${ pattern } in ${ file }` );
			}

			contents = contents.replace(
				pattern,
				replacement.replace( '%s', version )
			);
		} );

		fs.writeFileSync( filePath, contents );
	} );

	const pkg = JSON.parse( fs.readFileSync( PACKAGE_FILE, 'utf8' ) );
	pkg.version = version;

	fs.writeFileSync( PACKAGE_FILE, `${ JSON.stringify( pkg, null, 2 ) }\n` );

	return version;
}

module.exports = setVersion;

if ( require.main === module ) {
	try {
		const version = setVersion( process.argv[ 2 ] );
		console.log( `Set version to ${ version }` );
	} catch ( error ) {
		console.error( `set-version: ${ error.message }` );
		process.exit( 1 );
	}
}
