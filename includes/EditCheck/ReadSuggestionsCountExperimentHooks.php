<?php

namespace WikimediaEvents\EditCheck;

use MediaWiki\Extension\TestKitchen\Sdk\ExperimentManagerInterface;
use MediaWiki\Output\Hook\BeforePageDisplayHook;
use MediaWiki\Skin\Skin;
use MediaWiki\User\Options\UserOptionsLookup;
use MediaWiki\User\User;

/**
 * TEMPORARY: A/B/C test of the edit suggestion indicator in read mode (T430712).
 * Remove this class and its hook registration when the test ends.
 *
 * The client sends the exposure event, in readSuggestionsCount.js, on pages where the
 * indicator shows. For the control group the indicator is hidden, so the client gets the
 * count but shows nothing.
 *
 * VisualEditor shows the indicator only if $wgVisualEditorEditCheckReadSuggestionsCount is
 * true. This class sets it to true for enrolled users, so that the experiment does not need
 * a configuration change.
 *
 * This class does not implement VisualEditorEditCheckReadSuggestionsIndicatorHook, because
 * CI for this extension does not load VisualEditor. The class must load without it.
 */
class ReadSuggestionsCountExperimentHooks implements BeforePageDisplayHook {

	public const EXPERIMENT_NAME = 'editcheck-read-suggestions-count';

	/**
	 * Treatment groups. Each group name is also the indicator to show.
	 */
	public const TREATMENT_GROUPS = [ 'lightbulb', 'count' ];

	/**
	 * Skins where the indicator is on an edit button. readSuggestionsCount.js has the same skins.
	 */
	private const SKINS = [ 'vector-2022', 'minerva' ];

	private const MIN_EDIT_COUNT = 1;
	private const MAX_EDIT_COUNT = 150;

	/**
	 * The indicator for the user's group, or null if the user is not enrolled.
	 * onBeforePageDisplay sets it before the skin runs the indicator hook.
	 */
	private ?string $groupIndicator = null;

	public function __construct(
		private readonly ExperimentManagerInterface $experimentManager,
		private readonly UserOptionsLookup $userOptionsLookup,
	) {
	}

	/** @inheritDoc */
	public function onBeforePageDisplay( $out, $skin ): void {
		$user = $skin->getUser();
		// This hook runs on all page views. Skip users who can never see the indicator before
		// getExperiment(), because it logs and records metrics for users who are not enrolled.
		if ( !in_array( $skin->getSkinName(), self::SKINS, true ) || !$user->isNamed() ) {
			return;
		}
		$experiment = $this->experimentManager->getExperiment(
			self::EXPERIMENT_NAME,
			fn () => [
				'isUserExcluded' => !$this->isEligible( $user ),
				// readSuggestionsCount.js sends the event.
				'sendFailEvent' => false,
			]
		);
		if ( !$experiment->isAssignedGroup( 'control', ...self::TREATMENT_GROUPS ) ) {
			return;
		}
		$this->groupIndicator = $experiment->isAssignedGroup( 'control' ) ? 'hidden' : $experiment->getAssignedGroup();
		// VisualEditor reads this through GlobalVarConfig when the skin builds its navigation links.
		// That occurs after this hook.
		$GLOBALS['wgVisualEditorEditCheckReadSuggestionsCount'] = true;
	}

	/**
	 * @see \MediaWiki\Extension\VisualEditor\VisualEditorEditCheckReadSuggestionsIndicatorHook
	 * @param Skin $skin
	 * @param string|null &$indicator
	 */
	public function onVisualEditorEditCheckReadSuggestionsIndicator( Skin $skin, ?string &$indicator ): void {
		$indicator = $this->groupIndicator;
	}

	/**
	 * Together with the skin and named-user checks in onBeforePageDisplay(), keep this the same
	 * as suggestionEligibility.js and readSuggestionsCount.js. Users that the client excludes
	 * get no exposure event, so they must not see an indicator.
	 */
	private function isEligible( User $user ): bool {
		$editCount = $user->getEditCount() ?? 0;
		return $editCount >= self::MIN_EDIT_COUNT &&
			(
				$editCount <= self::MAX_EDIT_COUNT ||
				// '0': VisualEditor showed the welcome dialog.
				// '2': the user is in the control group and readSuggestionsCount.js
				// found that they would see it.
				in_array( (string)$this->userOptionsLookup->getOption(
					$user, 'visualeditor-editcheck-showdiscoverabilitywelcome'
				), [ '0', '2' ], true )
			) &&
			!$this->userOptionsLookup->getBoolOption( $user, 'visualeditor-editcheck-suggestions' );
	}
}
