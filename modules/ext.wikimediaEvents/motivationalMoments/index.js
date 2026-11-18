const EXPERIMENT_NAME = 'motivational-moments-aa-test';

async function onReadingListsAction( action, subtype ) {
	if ( action === 'init' && subtype === 'load_custom_list_page' ) {
		const experiment = await mw.testKitchen.getExperiment( EXPERIMENT_NAME );
		experiment.sendExposure();
	}
}

function initMotivationalMomentsExperiment() {
	if ( mw.config.get( 'wgCanonicalSpecialPageName' ) === 'Saved' ) {
		mw.hook( 'readingLists.actions' ).add( onReadingListsAction );
	}
}

$( () => {
	if ( !window.QUnit ) {
		initMotivationalMomentsExperiment();
	}
} );

module.exports = { initMotivationalMomentsExperiment };
