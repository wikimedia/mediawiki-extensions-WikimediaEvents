<?php

namespace WikimediaEvents\Tests\Unit\EditCheck;

use MediaWiki\Extension\TestKitchen\Sdk\ExperimentInterface;
use MediaWiki\Extension\TestKitchen\Sdk\ExperimentManagerInterface;
use MediaWiki\Output\OutputPage;
use MediaWiki\Skin\Skin;
use MediaWiki\User\Options\UserOptionsLookup;
use MediaWiki\User\User;
use MediaWikiUnitTestCase;
use WikimediaEvents\EditCheck\ReadSuggestionsCountExperimentHooks;

/**
 * @covers \WikimediaEvents\EditCheck\ReadSuggestionsCountExperimentHooks
 */
class ReadSuggestionsCountExperimentHooksTest extends MediaWikiUnitTestCase {

	private const FEATURE_FLAG = 'wgVisualEditorEditCheckReadSuggestionsCount';

	protected function tearDown(): void {
		unset( $GLOBALS[self::FEATURE_FLAG] );
		parent::tearDown();
	}

	public static function provideIndicator(): iterable {
		yield 'lightbulb' => [ [ 'group' => 'lightbulb' ], 'lightbulb' ];
		yield 'count' => [ [ 'group' => 'count' ], 'count' ];
		yield 'control' => [ [ 'group' => 'control' ], 'hidden' ];
		yield 'control, not eligible' => [ [ 'group' => 'control', 'named' => false ], null ];
		yield 'unknown group' => [ [ 'group' => 'other' ], null ];
		yield 'not enrolled' => [ [ 'group' => null ], null ];
		yield 'temporary or anonymous user' => [ [ 'named' => false ], null ];
		yield 'too many edits' => [ [ 'editCount' => 151 ], null ];
		yield 'maximum edits' => [ [ 'editCount' => 150 ], 'count' ];
		yield 'no edits' => [ [ 'editCount' => 0 ], null ];
		yield 'no edits, control' => [ [ 'group' => 'control', 'editCount' => 0 ], null ];
		yield 'no edits, welcome seen' => [ [ 'editCount' => 0, 'welcomePref' => '0' ], null ];
		yield 'minimum edits' => [ [ 'editCount' => 1 ], 'count' ];
		yield 'suggestion mode already enabled' => [ [ 'suggestionsPref' => true ], null ];
		yield 'too many edits, welcome seen' => [ [ 'editCount' => 151, 'welcomePref' => '0' ], 'count' ];
		yield 'too many edits, control would have seen welcome' => [
			[ 'group' => 'control', 'editCount' => 151, 'welcomePref' => '2' ], 'hidden'
		];
		yield 'too many edits, welcome not seen' => [ [ 'editCount' => 151, 'welcomePref' => '1' ], null ];
		yield 'welcome seen, suggestion mode already enabled' => [
			[ 'welcomePref' => '0', 'suggestionsPref' => true ], null
		];
		yield 'minerva' => [ [ 'skin' => 'minerva' ], 'count' ];
		yield 'other skin' => [ [ 'skin' => 'monobook' ], null ];
		yield 'control, other skin' => [ [ 'group' => 'control', 'skin' => 'monobook' ], null ];
	}

	/**
	 * @dataProvider provideIndicator
	 */
	public function testIndicator( array $options, ?string $expected ): void {
		$options += [
			'group' => 'count', 'named' => true, 'editCount' => 10, 'suggestionsPref' => false,
			'skin' => 'vector-2022', 'welcomePref' => null,
		];

		$experiment = $this->createMock( ExperimentInterface::class );
		$experiment->method( 'isAssignedGroup' )->willReturnCallback(
			static fn ( string ...$groups ) => in_array( $options['group'], $groups, true )
		);
		$experiment->method( 'getAssignedGroup' )->willReturn( $options['group'] );
		$experiment->expects( $this->never() )->method( 'sendExposure' );
		$unenrolledExperiment = $this->createMock( ExperimentInterface::class );
		$unenrolledExperiment->method( 'isAssignedGroup' )->willReturn( false );
		$experimentManager = $this->createMock( ExperimentManagerInterface::class );
		// Apply the eligibility check, the same as Test Kitchen does.
		$experimentManager->method( 'getExperiment' )->willReturnCallback(
			function ( string $name, callable $getExclusion ) use ( $experiment, $unenrolledExperiment ) {
				$this->assertSame( ReadSuggestionsCountExperimentHooks::EXPERIMENT_NAME, $name );
				$exclusion = $getExclusion();
				$this->assertFalse( $exclusion['sendFailEvent'], 'The client sends the event' );
				return $exclusion['isUserExcluded'] ? $unenrolledExperiment : $experiment;
			}
		);

		$user = $this->createMock( User::class );
		$user->method( 'isNamed' )->willReturn( $options['named'] );
		$user->method( 'getEditCount' )->willReturn( $options['editCount'] );
		$skin = $this->createMock( Skin::class );
		$skin->method( 'getUser' )->willReturn( $user );
		$skin->method( 'getSkinName' )->willReturn( $options['skin'] );

		$userOptionsLookup = $this->createMock( UserOptionsLookup::class );
		$userOptionsLookup->method( 'getBoolOption' )
			->with( $user, 'visualeditor-editcheck-suggestions' )
			->willReturn( $options['suggestionsPref'] );
		$userOptionsLookup->method( 'getOption' )
			->with( $user, 'visualeditor-editcheck-showdiscoverabilitywelcome' )
			->willReturn( $options['welcomePref'] );

		$hooks = new ReadSuggestionsCountExperimentHooks( $experimentManager, $userOptionsLookup );
		$hooks->onBeforePageDisplay( $this->createMock( OutputPage::class ), $skin );
		$this->assertSame( $expected !== null, $GLOBALS[self::FEATURE_FLAG] ?? false, 'feature flag' );

		$indicator = 'count';
		$hooks->onVisualEditorEditCheckReadSuggestionsIndicator( $skin, $indicator );
		$this->assertSame( $expected, $indicator );
	}

	public function testNoExperimentLookupIfNotEligible(): void {
		$experimentManager = $this->createMock( ExperimentManagerInterface::class );
		$experimentManager->expects( $this->never() )->method( 'getExperiment' );
		$user = $this->createMock( User::class );
		$user->method( 'isNamed' )->willReturn( false );
		$skin = $this->createMock( Skin::class );
		$skin->method( 'getUser' )->willReturn( $user );
		$skin->method( 'getSkinName' )->willReturn( 'vector-2022' );

		( new ReadSuggestionsCountExperimentHooks(
			$experimentManager, $this->createMock( UserOptionsLookup::class )
		) )->onBeforePageDisplay( $this->createMock( OutputPage::class ), $skin );
		$this->assertArrayNotHasKey( self::FEATURE_FLAG, $GLOBALS );
	}

	public function testNoIndicatorWithoutPageDisplay(): void {
		$indicator = 'count';
		( new ReadSuggestionsCountExperimentHooks(
			$this->createMock( ExperimentManagerInterface::class ),
			$this->createMock( UserOptionsLookup::class )
		) )->onVisualEditorEditCheckReadSuggestionsIndicator( $this->createMock( Skin::class ), $indicator );
		$this->assertNull( $indicator );
	}

}
