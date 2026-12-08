/**
 * This instrument sends one event at page load for logged-in users
 *
 * We initially want this to run on 100% of enwiki traffic
 *
 * Interaction Data
 *   action_context: a secure hash of the user's id
 *
 * Contextual attributes
 *   The instrument is configured with these attributes in Test Kitchen:
 *     * performer_edit_count_bucket
 *     * performer_registration_dt: The time when the account was made on this wiki.
 *       The downstream refinery job buckets this and discards the raw value.
 *
 * Ideally a server-side transform would copy only the user id hash and rough
 *   timestamp to output
 */
const INSTRUMENT_NAME = 'active-reader-baseline-2026-04';

// Emit for every logged-in user
if ( mw.user.isNamed() ) {
	hashString( String( mw.user.getId() ) ).then( ( userIdHash ) => {
		const instrument = mw.testKitchen.getInstrument( INSTRUMENT_NAME );
		const interactionData = {
			action_context: userIdHash
		};
		instrument.send( 'page_load', interactionData );
	} );
}

/**
 * Secure hash function
 *
 * @param {string} message what to hash
 *
 * @return {string} sha-256 hash of message
 */
async function hashString( message ) {
	const msgBuffer = new TextEncoder().encode( message );
	const hashBuffer = await crypto.subtle.digest( 'SHA-256', msgBuffer );
	const hashArray = Array.from( new Uint8Array( hashBuffer ) );
	return hashArray.map( ( b ) => b.toString( 16 ).padStart( 2, '0' ) ).join( '' );
}
