/**
 * Adds the given context to the `action_context` field of all events sent by the generic
 * instrumentation.
 *
 * @example
 *  const { anyPageVisit, withContext } = require( 'ext.wikimediaEvents.testKitchen' );
 *
 *  // This instrumentation will send an `action=page_visit` event with `action_context.user_role`
 *  // set.
 *  const anyPageVisitWithUserRole = withContext( anyPageVisit(), {
 *      user_role: getUserRole()
 *  } );
 *
 *  const e = await mw.testKitchen.getExperiment( 'my-awesome-experiment' );
 *
 *  e.use( anyPageVisitWithUserRole );
 *
 * @param {mw.testKitchen.GenericInstrumentation} instrumentation
 * @param {Object|Function} context Can also be a function that lazily computes and returns the
 *   extra context only when the event is actually sent. The function can be async, but if it fails,
 *   the event is sent without the added context.
 * @return {mw.testKitchen.GenericInstrumentation}
 */
function withContext( instrumentation, context ) {
	return ( eventSender ) => {
		const sendWithContext = ( action, interactionData, contextualAttributes, resolvedContext ) => {
			interactionData = interactionData || {};
			let actionContext = {};

			if ( interactionData.action_context ) {
				actionContext = JSON.parse( interactionData.action_context );
			}

			actionContext = Object.assign(
				actionContext,
				resolvedContext
			);

			interactionData.action_context = JSON.stringify( actionContext );

			eventSender.send( action, interactionData, contextualAttributes );
		};
		/** @type {mw.testKitchen.EventSenderInterface} */
		const wrappedEventSender = {
			send( action, interactionData, contextualAttributes ) {
				if ( typeof context === 'function' ) {
					// Allow both sync and async functions
					Promise.resolve().then( context )
						// Send the event without the added context if this failed
						.catch( () => ( {} ) )
						.then( ( resolvedContext ) => sendWithContext(
							action, interactionData, contextualAttributes, resolvedContext
						) );
				} else {
					sendWithContext( action, interactionData, contextualAttributes, context );
				}
			}
		};

		instrumentation( wrappedEventSender );
	};
}

module.exports = {
	withContext
};
