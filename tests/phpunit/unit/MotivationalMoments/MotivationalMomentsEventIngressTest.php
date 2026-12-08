<?php

declare( strict_types = 1 );

namespace WikimediaEvents\Tests\Unit\MotivationalMoments;

use MediaWiki\Extension\CampaignEvents\DomainEvent\EventRegistrationCreatedEvent;
use MediaWiki\Extension\CampaignEvents\DomainEvent\ParticipantRegisteredEvent;
use MediaWiki\Extension\TestKitchen\Sdk\ExperimentInterface;
use MediaWiki\Extension\TestKitchen\Sdk\ExperimentManagerFactory;
use MediaWiki\Extension\TestKitchen\Sdk\ExperimentManagerInterface;
use MediaWiki\Extension\Thanks\UserThankedEvent;
use MediaWiki\Extension\WikiLove\UserWikiLoveReceivedEvent;
use MediaWiki\User\UserIdentityValue;
use MediaWiki\User\UserNameUtils;
use MediaWikiUnitTestCase;
use WikimediaEvents\MotivationalMoments\MotivationalMomentsEventIngress;

/**
 * @covers \WikimediaEvents\MotivationalMoments\MotivationalMomentsEventIngress
 */
class MotivationalMomentsEventIngressTest extends MediaWikiUnitTestCase {
	private const TEMP_USER_NAME = '~2026-1';

	protected function setUp(): void {
		parent::setUp();
		// Ensure that TK is available, as unit tests skip extension dependency checks
		if ( !interface_exists( ExperimentInterface::class ) ) {
			$this->markTestSkipped( 'This test requires TestKitchen' );
		}
	}

	/**
	 * Returns an experiment manager expecting one call of send() with the given action for each active experiment.
	 *
	 * @param string $action
	 * @return ExperimentManagerInterface
	 */
	private function newExperimentManagerExpectingSend( string $action ): ExperimentManagerInterface {
		$seenExperiments = [];
		$experimentManager = $this->createMock( ExperimentManagerInterface::class );
		// The A/A test and the A/B test.
		$experimentManager->expects( $this->exactly( 2 ) )
			->method( 'getExperiment' )
			->willReturnCallback( function ( string $name ) use ( $action, &$seenExperiments ) {
				$this->assertNotContains( $name, $seenExperiments, 'Each experiment is requested only once' );
				$seenExperiments[] = $name;
				$experiment = $this->createMock( ExperimentInterface::class );
				$experiment->expects( $this->once() )->method( 'send' )->with( $action );
				return $experiment;
			} );
		return $experimentManager;
	}

	/**
	 * @param ExperimentManagerInterface $experimentManager For the user of the request
	 * @param array $experimentManagersByUser List of [ UserIdentity, ExperimentManagerInterface ]
	 */
	private function getHandler(
		ExperimentManagerInterface $experimentManager,
		array $experimentManagersByUser = [],
	): MotivationalMomentsEventIngress {
		$experimentManagerFactory = $this->createMock( ExperimentManagerFactory::class );
		$experimentManagerFactory->expects( $this->exactly( count( $experimentManagersByUser ) ) )
			->method( 'newForUser' )
			->willReturnMap( $experimentManagersByUser );

		$userNameUtils = $this->createMock( UserNameUtils::class );
		$userNameUtils->method( 'isTemp' )
			->willReturnCallback( fn ( string $name ): bool => $name === self::TEMP_USER_NAME );

		return new MotivationalMomentsEventIngress(
			$experimentManager,
			$experimentManagerFactory,
			$userNameUtils,
		);
	}

	/** @dataProvider provideHandleUserThankedEvent */
	public function testHandleUserThankedEvent( bool $recipientIsTemp ) {
		if ( !class_exists( UserThankedEvent::class ) ) {
			$this->markTestSkipped( 'This test requires Thanks' );
		}

		$recipient = new UserIdentityValue( 1, $recipientIsTemp ? self::TEMP_USER_NAME : 'Alice' );
		$event = $this->createMock( UserThankedEvent::class );
		$event->method( 'getRecipient' )->willReturn( $recipient );

		$experimentManagersByUser = $recipientIsTemp
			? []
			: [ [ $recipient, $this->newExperimentManagerExpectingSend( 'thanks_received' ) ] ];

		$handler = $this->getHandler(
			$this->newExperimentManagerExpectingSend( 'thanks_given' ),
			$experimentManagersByUser
		);
		$handler->handleUserThankedEvent( $event );
	}

	public static function provideHandleUserThankedEvent() {
		yield 'Named recipient' => [ false ];
		yield 'Temp recipient' => [ true ];
	}

	public function testHandleEventRegistrationCreatedEvent() {
		if ( !class_exists( EventRegistrationCreatedEvent::class ) ) {
			$this->markTestSkipped( 'This test requires CampaignEvents' );
		}

		$performer = new UserIdentityValue( 5, 'Albert' );
		$event = $this->createMock( EventRegistrationCreatedEvent::class );
		$event->method( 'getPerformer' )->willReturn( $performer );

		$handler = $this->getHandler(
			$this->createNoOpMock( ExperimentManagerInterface::class ),
			[ [ $performer, $this->newExperimentManagerExpectingSend( 'event_created' ) ] ],
		);
		$handler->handleEventRegistrationCreatedEvent( $event );
	}

	public function testHandleParticipantRegisteredEvent() {
		if ( !class_exists( ParticipantRegisteredEvent::class ) ) {
			$this->markTestSkipped( 'This test requires CampaignEvents' );
		}

		$participant = new UserIdentityValue( 87, 'Rick' );
		$event = $this->createMock( ParticipantRegisteredEvent::class );
		$event->method( 'getParticipant' )->willReturn( $participant );

		$handler = $this->getHandler(
			$this->createNoOpMock( ExperimentManagerInterface::class ),
			[ [ $participant, $this->newExperimentManagerExpectingSend( 'event_joined' ) ] ],
		);
		$handler->handleParticipantRegisteredEvent( $event );
	}

	/** @dataProvider provideHandleUserWikiLoveReceivedEvent */
	public function testHandleUserWikiLoveReceivedEvent( bool $performerIsTemp ) {
		if ( !class_exists( UserWikiLoveReceivedEvent::class ) ) {
			$this->markTestSkipped( 'This test requires WikiLove' );
		}

		$performer = new UserIdentityValue( 2, $performerIsTemp ? self::TEMP_USER_NAME : 'Bob' );
		$event = $this->createMock( UserWikiLoveReceivedEvent::class );
		$event->method( 'getPerformer' )->willReturn( $performer );

		$experimentManagersByUser = $performerIsTemp
			? []
			: [ [ $performer, $this->newExperimentManagerExpectingSend( 'wikilove_given' ) ] ];

		$handler = $this->getHandler(
			$this->createNoOpMock( ExperimentManagerInterface::class ),
			$experimentManagersByUser,
		);
		$handler->handleUserWikiLoveReceivedEvent( $event );
	}

	public static function provideHandleUserWikiLoveReceivedEvent() {
		yield 'Named performer' => [ false ];
		yield 'Temp performer' => [ true ];
	}
}
