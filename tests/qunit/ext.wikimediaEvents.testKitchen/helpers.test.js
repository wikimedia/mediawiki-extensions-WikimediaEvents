'use strict';

const helpers = require( 'ext.wikimediaEvents.testKitchen/helpers.js' );

QUnit.module( 'ext.wikimediaEvents.testKitchen/helpers/withContext', QUnit.newMwEnvironment( {
	beforeEach() {
		this.withContext = helpers.withContext;
		this.eventSender = {
			sendCalls: [],

			send( action, interactionData, contextualAttributes ) {
				this.sendCalls.push( [ action, interactionData, contextualAttributes ] );
			},

			reset() {
				this.sendCalls = [];
			}
		};
	},

	afterEach() {
		this.eventSender.reset();
	}
} ) );

QUnit.test.each(
	'it should add the given context',
	{
		'no interaction data given': [ undefined, '{"Hello":"World!"}' ],
		'no action_context given': [ { property: 'value' }, '{"Hello":"World!"}' ],
		'action_context given': [
			{
				action_context: '{"foo":"bar"}'
			},
			'{"foo":"bar","Hello":"World!"}'
		]
	},
	function ( assert, [ interactionData, expectedActionContext ] ) {
		const instrumentation = ( eventSender ) => {
			eventSender.send( 'foo', interactionData );
		};

		const wrappedInstrumentation = this.withContext( instrumentation, {
			Hello: 'World!'
		} );

		wrappedInstrumentation( this.eventSender );

		const { sendCalls } = this.eventSender;

		assert.strictEqual( sendCalls.length, 1 );
		assert.strictEqual( sendCalls[ 0 ][ 0 ], 'foo' );
		assert.strictEqual( sendCalls[ 0 ][ 1 ].action_context, expectedActionContext );
	}
);

/**
 * Wait until all the pending promise callbacks are run.
 *
 * @return {Promise}
 */
function flushPromises() {
	return new Promise( ( resolve ) => {
		setTimeout( resolve );
	} );
}

QUnit.test.each(
	'it should add the context that a function gives',
	{
		'sync function': [ () => ( { Hello: 'World!' } ) ],
		'async function': [ async () => ( { Hello: 'World!' } ) ]
	},
	async function ( assert, [ contextClosure ] ) {
		const wrappedInstrumentation = this.withContext(
			( eventSender ) => eventSender.send( 'foo', { action_context: '{"foo":"bar"}' } ),
			contextClosure
		);

		wrappedInstrumentation( this.eventSender );
		await flushPromises();

		const { sendCalls } = this.eventSender;

		assert.strictEqual( sendCalls.length, 1 );
		assert.strictEqual( sendCalls[ 0 ][ 0 ], 'foo' );
		assert.strictEqual( sendCalls[ 0 ][ 1 ].action_context, '{"foo":"bar","Hello":"World!"}' );
	}
);

QUnit.test.each(
	'it should send the event without the added context if the function fails',
	{
		'sync function throws': [ () => {
			throw new Error( 'Failure' );
		} ],
		'async function rejects': [ async () => {
			throw new Error( 'Failure' );
		} ]
	},
	async function ( assert, [ context ] ) {
		const wrappedInstrumentation = this.withContext(
			( eventSender ) => eventSender.send( 'foo', { action_context: '{"foo":"bar"}' } ),
			context
		);

		wrappedInstrumentation( this.eventSender );
		await flushPromises();

		const { sendCalls } = this.eventSender;

		assert.strictEqual( sendCalls.length, 1, 'the event was sent once' );
		assert.strictEqual( sendCalls[ 0 ][ 1 ].action_context, '{"foo":"bar"}' );
	}
);

QUnit.test( 'it should call the function only when an event is sent', async function ( assert ) {
	const context = this.sandbox.stub().returns( { some_attribute: 'value' } );
	let sendFromInstrumentation;
	const wrappedInstrumentation = this.withContext(
		( eventSender ) => {
			sendFromInstrumentation = () => eventSender.send( 'foo' );
		},
		context
	);

	wrappedInstrumentation( this.eventSender );
	assert.true( context.notCalled, 'the function was not called before the event' );

	sendFromInstrumentation();
	sendFromInstrumentation();
	await flushPromises();

	assert.strictEqual( context.callCount, 2, 'the function was called for each event' );
	assert.strictEqual( this.eventSender.sendCalls.length, 2, 'two events were sent' );
} );
