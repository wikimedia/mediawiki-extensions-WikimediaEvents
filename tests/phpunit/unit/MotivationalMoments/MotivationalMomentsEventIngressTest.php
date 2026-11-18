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

	private function getHandler(
		ExperimentInterface $experiment,
		array $experimentsByUserReturnMap = [],
	): MotivationalMomentsEventIngress {
		$experimentManager = $this->createMock( ExperimentManagerInterface::class );
		$experimentManager->method( 'getExperiment' )->willReturn( $experiment );

		$experimentManagerReturnMap = [];
		foreach ( $experimentsByUserReturnMap as [ $user, $userExperiment ] ) {
			$userManager = $this->createMock( ExperimentManagerInterface::class );
			$userManager->method( 'getExperiment' )->willReturn( $userExperiment );
			$experimentManagerReturnMap[] = [ $user, $userManager ];
		}

		$experimentManagerFactory = $this->createMock( ExperimentManagerFactory::class );
		$experimentManagerFactory->expects( $this->exactly( count( $experimentsByUserReturnMap ) ) )
			->method( 'newForUser' )
			->willReturnMap( $experimentManagerReturnMap );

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

		$performerExperiment = $this->createMock( ExperimentInterface::class );
		$performerExperiment->expects( $this->once() )->method( 'send' )->with( 'thanks_given' );
		if ( $recipientIsTemp ) {
			$experimentsByUserReturnMap = [];
		} else {
			$recipientExperiment = $this->createMock( ExperimentInterface::class );
			$recipientExperiment->expects( $this->once() )->method( 'send' )->with( 'thanks_received' );
			$experimentsByUserReturnMap = [ [ $recipient, $recipientExperiment ] ];
		}

		$handler = $this->getHandler( $performerExperiment, $experimentsByUserReturnMap );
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

		$experiment = $this->createMock( ExperimentInterface::class );
		$experiment->expects( $this->once() )->method( 'send' )->with( 'event_created' );

		$handler = $this->getHandler(
			$this->createNoOpMock( ExperimentInterface::class ),
			[ [ $performer, $experiment ] ],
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

		$experiment = $this->createMock( ExperimentInterface::class );
		$experiment->expects( $this->once() )->method( 'send' )->with( 'event_joined' );

		$handler = $this->getHandler(
			$this->createNoOpMock( ExperimentInterface::class ),
			[ [ $participant, $experiment ] ],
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

		if ( $performerIsTemp ) {
			$experimentsByUserReturnMap = [];
		} else {
			$performerExperiment = $this->createMock( ExperimentInterface::class );
			$performerExperiment->expects( $this->once() )->method( 'send' )->with( 'wikilove_given' );
			$experimentsByUserReturnMap = [ [ $performer, $performerExperiment ] ];
		}

		$handler = $this->getHandler(
			$this->createNoOpMock( ExperimentInterface::class ),
			$experimentsByUserReturnMap,
		);
		$handler->handleUserWikiLoveReceivedEvent( $event );
	}

	public static function provideHandleUserWikiLoveReceivedEvent() {
		yield 'Named performer' => [ false ];
		yield 'Temp performer' => [ true ];
	}
}
