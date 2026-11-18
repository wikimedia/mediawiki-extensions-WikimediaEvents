const EXPERIMENT_NAME = 'motivational-moments-aa-test';

async function onReadingListsAction( action, subtype ) {
	if ( action === 'init' && subtype === 'load_custom_list_page' ) {
		const experiment = await mw.testKitchen.getExperiment( EXPERIMENT_NAME );
		experiment.sendExposure();
	}
}

async function initMotivationalMomentsExperiment() {
	if ( !mw.user.isNamed() ) {
		return;
	}

	if ( mw.config.get( 'wgCanonicalSpecialPageName' ) === 'Saved' ) {
		mw.hook( 'readingLists.actions' ).add( onReadingListsAction );
	}

	const experiment = await mw.testKitchen.getExperiment( EXPERIMENT_NAME );
	const editSaved = require( './../editSaved.js' );
	experiment.use( editSaved );
}

$( () => {
	if ( !window.QUnit ) {
		initMotivationalMomentsExperiment();
	}
} );

module.exports = { initMotivationalMomentsExperiment };
