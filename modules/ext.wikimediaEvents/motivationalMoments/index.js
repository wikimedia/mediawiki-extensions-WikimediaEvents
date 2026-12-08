const AA_EXPERIMENT_NAME = 'motivational-moments-aa-test';
const AB_TEST_NAME = 'de1-2-signals-on-collections';

async function onReadingListsAction( action, subtype ) {
	if ( action === 'init' && subtype === 'load_custom_list_page' ) {
		const aaExperiment = await mw.testKitchen.getExperiment( AA_EXPERIMENT_NAME );
		aaExperiment.sendExposure();

		const abTest = await mw.testKitchen.getExperiment( AB_TEST_NAME );
		abTest.send( 'collection_page_visit' );
	}
}

/**
 * Borrowed from CampaignEvents' isArticleSaved() in ext.campaignEvents.beforeYouGo
 *
 * @return {Promise<boolean>}
 */
async function currentPageIsInAnyUserCollection() {
	await mw.loader.using( 'mediawiki.api' );
	try {
		const response = await new mw.Api().get( {
			action: 'query',
			meta: 'readinglists',
			rlproject: '@local',
			rltitle: mw.config.get( 'wgPageName' ),
			rllimit: 1,
			formatversion: 2
		} );
		return response.query.readinglists.length > 0;
	} catch ( code ) {
		// ReadingLists sets up the lists of a user only when they first save a page.
		if ( code === 'readinglists-db-error-not-set-up' ) {
			return false;
		}
		throw code;
	}
}

async function initMotivationalMomentsExperiments() {
	if ( !mw.user.isNamed() ) {
		return;
	}

	if ( mw.config.get( 'wgCanonicalSpecialPageName' ) === 'Saved' ) {
		mw.hook( 'readingLists.actions' ).add( onReadingListsAction );
	}

	const editSaved = require( './../editSaved.js' );
	const { withContext } = require( 'ext.wikimediaEvents.testKitchen' );

	const aaExperiment = await mw.testKitchen.getExperiment( AA_EXPERIMENT_NAME );
	aaExperiment.use( editSaved );

	const abTest = await mw.testKitchen.getExperiment( AB_TEST_NAME );
	const editSavedWithPageInCollection = withContext(
		editSaved,
		async () => ( {
			article_is_in_collection: await currentPageIsInAnyUserCollection()
		} )
	);
	abTest.use( editSavedWithPageInCollection );
}

$( () => {
	if ( !window.QUnit ) {
		initMotivationalMomentsExperiments();
	}
} );

module.exports = { initMotivationalMomentsExperiments };
