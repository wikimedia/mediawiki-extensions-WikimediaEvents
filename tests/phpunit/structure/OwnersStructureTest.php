<?php

namespace WikimediaEvents\Tests;

use MediaWiki\Tests\Structure\OwnersStructureTestBase;

/**
 * @coversNothing
 */
class OwnersStructureTest extends OwnersStructureTestBase {
	/**
	 * @inheritDoc
	 */
	public function getUntestedFiles(): array {
		return array_merge(
			parent::getUntestedFiles(),
			[
				// Common modules unowned
				'/modules/ext.wikimediaEvents/index.js',
				'/includes/ServiceWiring.php',
				'/includes/WikimediaEventsHooks.php',
				// unclaimed
				'/includes/AuthManagerStatsdHandler.php',
				'/includes/PeriodicMetrics',
				'/includes/ApiWikimediaEventsBlockedEdit.php',
				'/includes/BlockMetrics',
				'/includes/BlockUtils.php',
				'/includes/WikimediaEventsCountryCodeLookup.php',
				'/includes/EditPage',
				'/includes/IPReputationHooks.php',
				'/includes/Hooks/',
				'/includes/CreateAccount/',
				'/includes/AccountCreation',
				'/includes/Api/',
				'/includes/VectorPrefDiffInstrumentation.php',
				'/includes/SpecialWikimediaDebug.php',
				'/includes/Services/',
				'/includes/PrefUpdateInstrumentation.php',
				'/includes/TemporaryAccounts/FlaggedRevsTemporaryAccountsInstrumentation.php',
				'/includes/TemporaryAccounts/AbstractTemporaryAccountsInstrumentation.php',
				'/includes/TemporaryAccounts/GlobalBlockingTemporaryAccountsInstrumentation.php',
				'/modules/ext.wikimediaEvents.visualEditor',
			]
		);
	}

	/**
	 * @inheritDoc
	 */
	public function getOwnersFile(): string {
		return __DIR__ . '/../../../OWNERS.md';
	}

	/**
	 * @inheritDoc
	 */
	public function getFolders(): array {
		return [
			'includes',
			'modules'
		];
	}
}
