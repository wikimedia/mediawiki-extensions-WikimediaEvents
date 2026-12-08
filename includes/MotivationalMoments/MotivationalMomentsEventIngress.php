<?php

/** @phan-file-suppress PhanUndeclaredTypeParameter,PhanUndeclaredClassMethod Lots of other extensions' classes */

namespace WikimediaEvents\MotivationalMoments;

use MediaWiki\DomainEvent\DomainEventIngress;
use MediaWiki\Extension\CampaignEvents\DomainEvent\EventRegistrationCreatedEvent;
use MediaWiki\Extension\CampaignEvents\DomainEvent\ParticipantRegisteredEvent;
use MediaWiki\Extension\TestKitchen\Sdk\ExperimentManagerFactory;
use MediaWiki\Extension\TestKitchen\Sdk\ExperimentManagerInterface;
use MediaWiki\Extension\Thanks\UserThankedEvent;
use MediaWiki\Extension\WikiLove\UserWikiLoveReceivedEvent;
use MediaWiki\User\UserNameUtils;

/**
 * This would implement the following interfaces but can't due to T444383:
 * UserThankedListener, ParticipantRegisteredListener, EventRegistrationCreatedListener, UserWikiLoveReceivedListener
 */
class MotivationalMomentsEventIngress extends DomainEventIngress {
	private const AA_EXPERIMENT_NAME = 'motivational-moments-aa-test';
	private const AB_TEST_NAME = 'de1-2-signals-on-collections';

	public function __construct(
		private readonly ExperimentManagerInterface $experimentManager,
		private readonly ExperimentManagerFactory $experimentManagerFactory,
		private readonly UserNameUtils $userNameUtils,
	) {
	}

	private function sendEventToAllExperiments( ExperimentManagerInterface $experimentManager, string $action ): void {
		$experiments = [
			$experimentManager->getExperiment( self::AA_EXPERIMENT_NAME ),
			$experimentManager->getExperiment( self::AB_TEST_NAME ),
		];
		foreach ( $experiments as $experiment ) {
			$experiment->send( $action );
		}
	}

	public function handleUserThankedEvent( UserThankedEvent $event ): void {
		// The sender is guaranteed not to be temp.
		$this->sendEventToAllExperiments( $this->experimentManager, 'thanks_given' );

		$recipient = $event->getRecipient();
		if ( !$this->userNameUtils->isTemp( $recipient->getName() ) ) {
			$recipientExperimentManager = $this->experimentManagerFactory->newForUser( $recipient );
			$this->sendEventToAllExperiments( $recipientExperimentManager, 'thanks_received' );
		}
	}

	public function handleEventRegistrationCreatedEvent( EventRegistrationCreatedEvent $event ): void {
		// Registration can be enabled via REST APIs, but enrollment isn't initialized there (T445451),
		// so work around that bug.
		// Note, creating an event implies that the user is named.
		$experimentManager = $this->experimentManagerFactory->newForUser( $event->getPerformer() );
		$this->sendEventToAllExperiments( $experimentManager, 'event_created' );
	}

	public function handleParticipantRegisteredEvent( ParticipantRegisteredEvent $event ): void {
		// Registration most commonly happens via REST APIs, but enrollment isn't initialized there (T445451),
		// so work around that bug.
		// Note, registering for an event implies that the user is named.
		$experimentManager = $this->experimentManagerFactory->newForUser( $event->getParticipant() );
		$this->sendEventToAllExperiments( $experimentManager, 'event_joined' );
	}

	public function handleUserWikiLoveReceivedEvent( UserWikiLoveReceivedEvent $event ): void {
		$performer = $event->getPerformer();
		if ( !$this->userNameUtils->isTemp( $performer->getName() ) ) {
			$experimentManager = $this->experimentManagerFactory->newForUser( $performer );
			$this->sendEventToAllExperiments( $experimentManager, 'wikilove_given' );
		}

		// No wikilove_received in the instrumentation specs.
	}
}
