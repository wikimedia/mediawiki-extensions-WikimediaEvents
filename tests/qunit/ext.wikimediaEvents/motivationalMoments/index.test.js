'use strict';

const { initMotivationalMomentsExperiment } = require( 'ext.wikimediaEvents/motivationalMoments/index.js' );

QUnit.module( 'ext.wikimediaEvents/motivationalMoments', QUnit.newMwEnvironment(), ( hooks ) => {
	let experiment, getExperiment, addListener;

	hooks.beforeEach( function () {
		experiment = { sendExposure: this.sandbox.spy() };
		getExperiment = this.sandbox.stub( mw.testKitchen, 'getExperiment' ).resolves( experiment );
		addListener = this.sandbox.spy( mw.hook( 'readingLists.actions' ), 'add' );
	} );

	/**
	 * Run initMotivationalMomentsExperiment() on Special:Saved and return the listener that it added.
	 *
	 * @return {Function}
	 */
	async function initOnSavedAndGetListener() {
		mw.config.set( 'wgCanonicalSpecialPageName', 'Saved' );
		await initMotivationalMomentsExperiment();
		return addListener.firstCall.args[ 0 ];
	}

	QUnit.test( 'does not add a listener on other special pages', async ( assert ) => {
		mw.config.set( 'wgCanonicalSpecialPageName', 'Random' );
		await initMotivationalMomentsExperiment();
		assert.true( addListener.notCalled, 'no listener was added' );
	} );

	QUnit.test( 'does not add a listener outside special pages', async ( assert ) => {
		mw.config.set( 'wgCanonicalSpecialPageName', false );
		await initMotivationalMomentsExperiment();
		assert.true( addListener.notCalled, 'no listener was added' );
	} );

	QUnit.test( 'adds a listener on Special:Saved', async ( assert ) => {
		await initOnSavedAndGetListener();
		assert.true( addListener.calledOnce, 'one listener was added' );
	} );

	QUnit.test( 'sends exposure when a custom list is loaded', async ( assert ) => {
		const listener = await initOnSavedAndGetListener();
		await listener( 'init', 'load_custom_list_page' );
		assert.true(
			getExperiment.calledOnceWithExactly( 'motivational-moments-aa-test' ),
			'the correct experiment was requested'
		);
		assert.true( experiment.sendExposure.calledOnce, 'exposure was sent' );
	} );

	QUnit.test( 'does not send exposure for other actions', async ( assert ) => {
		const listener = await initOnSavedAndGetListener();
		await listener( 'init', 'load_collections_page' );
		assert.true( getExperiment.notCalled, 'the experiment was not requested' );
		assert.true( experiment.sendExposure.notCalled, 'exposure was not sent' );
	} );
} );
