'use strict';

const { initMotivationalMomentsExperiments } = require( 'ext.wikimediaEvents/motivationalMoments/index.js' );
const editSaved = require( 'ext.wikimediaEvents/editSaved.js' );
const testKitchenHelpers = require( 'ext.wikimediaEvents.testKitchen' );

const AA_EXPERIMENT_NAME = 'motivational-moments-aa-test';
const AB_TEST_NAME = 'de1-2-signals-on-collections';

QUnit.module( 'ext.wikimediaEvents/motivationalMoments', QUnit.newMwEnvironment(), ( hooks ) => {
	let isNamed, aaExperiment, abTest, getExperiment, addListener, withContext, apiGet;

	hooks.beforeEach( function () {
		const newExperiment = () => ( {
			sendExposure: this.sandbox.spy(),
			send: this.sandbox.spy(),
			use: this.sandbox.spy()
		} );
		isNamed = this.sandbox.stub( mw.user, 'isNamed' ).returns( true );
		aaExperiment = newExperiment();
		abTest = newExperiment();
		getExperiment = this.sandbox.stub( mw.testKitchen, 'getExperiment' );
		getExperiment.withArgs( AA_EXPERIMENT_NAME ).resolves( aaExperiment );
		getExperiment.withArgs( AB_TEST_NAME ).resolves( abTest );
		addListener = this.sandbox.spy( mw.hook( 'readingLists.actions' ), 'add' );
		withContext = this.sandbox.spy( testKitchenHelpers, 'withContext' );
		apiGet = this.sandbox.stub( mw.Api.prototype, 'get' );
	} );

	/**
	 * Run initMotivationalMomentsExperiments() on Special:Saved and return the listener that it added.
	 *
	 * @return {Function}
	 */
	async function initOnSavedAndGetListener() {
		mw.config.set( 'wgCanonicalSpecialPageName', 'Saved' );
		await initMotivationalMomentsExperiments();
		return addListener.firstCall.args[ 0 ];
	}

	/**
	 * Run initMotivationalMomentsExperiments() outside special pages and return the function that
	 * gives the added context of the edit_saved events of the A/B test.
	 *
	 * @return {Function}
	 */
	async function initAndGetEditSavedContext() {
		mw.config.set( 'wgCanonicalSpecialPageName', false );
		await initMotivationalMomentsExperiments();
		return withContext.firstCall.args[ 1 ];
	}

	QUnit.test( 'does nothing for users who are not named', async ( assert ) => {
		isNamed.returns( false );
		mw.config.set( 'wgCanonicalSpecialPageName', 'Saved' );
		await initMotivationalMomentsExperiments();
		assert.true( addListener.notCalled, 'no listener was added' );
		assert.true( getExperiment.notCalled, 'no experiment was requested' );
	} );

	QUnit.test( 'does not add a listener on other special pages', async ( assert ) => {
		mw.config.set( 'wgCanonicalSpecialPageName', 'Random' );
		await initMotivationalMomentsExperiments();
		assert.true( addListener.notCalled, 'no listener was added' );
	} );

	QUnit.test( 'does not add a listener outside special pages', async ( assert ) => {
		mw.config.set( 'wgCanonicalSpecialPageName', false );
		await initMotivationalMomentsExperiments();
		assert.true( addListener.notCalled, 'no listener was added' );
	} );

	QUnit.test( 'adds a listener on Special:Saved', async ( assert ) => {
		await initOnSavedAndGetListener();
		assert.true( addListener.calledOnce, 'one listener was added' );
	} );

	QUnit.test( 'sends events when a custom list is loaded', async ( assert ) => {
		const listener = await initOnSavedAndGetListener();
		await listener( 'init', 'load_custom_list_page' );
		assert.true( aaExperiment.sendExposure.calledOnce, 'A/A test: exposure was sent' );
		assert.true( aaExperiment.send.notCalled, 'A/A test: no other event was sent' );
		assert.true(
			abTest.send.calledOnceWithExactly( 'collection_page_visit' ),
			'A/B test: the visit event was sent'
		);
		// CampaignEvents sends the exposure of the A/B test.
		assert.true( abTest.sendExposure.notCalled, 'A/B test: exposure was not sent' );
	} );

	QUnit.test( 'does not send events for other actions', async ( assert ) => {
		const listener = await initOnSavedAndGetListener();
		await listener( 'init', 'load_collections_page' );
		assert.true( aaExperiment.sendExposure.notCalled, 'A/A test: exposure was not sent' );
		assert.true( abTest.send.notCalled, 'A/B test: no event was sent' );
	} );

	QUnit.test( 'tracks edits on any page', async ( assert ) => {
		mw.config.set( 'wgCanonicalSpecialPageName', false );
		await initMotivationalMomentsExperiments();
		assert.deepEqual(
			getExperiment.args,
			[ [ AA_EXPERIMENT_NAME ], [ AB_TEST_NAME ] ],
			'the correct experiments were requested'
		);
		assert.true(
			aaExperiment.use.calledOnceWithExactly( editSaved ),
			'A/A test: the editSaved instrument was used'
		);
		assert.true( withContext.calledOnce, 'A/B test: context was added once' );
		assert.strictEqual(
			withContext.firstCall.args[ 0 ],
			editSaved,
			'A/B test: context was added to the editSaved instrument'
		);
		assert.true(
			abTest.use.calledOnceWithExactly( withContext.firstCall.returnValue ),
			'A/B test: the editSaved instrument with context was used'
		);
		assert.true( aaExperiment.sendExposure.notCalled, 'A/A test: exposure was not sent' );
		assert.true( abTest.sendExposure.notCalled, 'A/B test: exposure was not sent' );
	} );

	QUnit.test( 'does not query reading lists before an edit is saved', async ( assert ) => {
		await initAndGetEditSavedContext();
		assert.true( apiGet.notCalled, 'no API request was sent' );
	} );

	QUnit.test.each(
		'adds whether the page is in a collection to edit_saved',
		{
			'page in a list': [ $.Deferred().resolve( { query: { readinglists: [ { id: 1 } ] } } ), true ],
			'page in no list': [ $.Deferred().resolve( { query: { readinglists: [] } } ), false ],
			'lists of the user not set up': [ $.Deferred().reject( 'readinglists-db-error-not-set-up' ), false ]
		},
		async ( assert, [ apiResponse, expectedIsInCollection ] ) => {
			mw.config.set( 'wgPageName', 'Some_page' );
			apiGet.returns( apiResponse.promise() );
			const getContext = await initAndGetEditSavedContext();

			assert.deepEqual(
				await getContext(),
				{ article_is_in_collection: expectedIsInCollection },
				'the context is correct'
			);
			assert.true( apiGet.calledOnce, 'one API request was sent' );
			assert.propContains(
				apiGet.firstCall.args[ 0 ],
				{ meta: 'readinglists', rlproject: '@local', rltitle: 'Some_page' },
				'the API request is for the current page'
			);
		}
	);

	QUnit.test( 'the context getter fails for other API errors', async ( assert ) => {
		apiGet.returns( $.Deferred().reject( 'http' ).promise() );
		const getContext = await initAndGetEditSavedContext();

		// withContext() then sends the event without the added context.
		await assert.rejects(
			getContext(),
			( error ) => error === 'http',
			'the error is not hidden'
		);
	} );
} );
