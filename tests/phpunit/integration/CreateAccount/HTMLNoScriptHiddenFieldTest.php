<?php
namespace WikimediaEvents\Tests\Integration\CreateAccount;

use MediaWiki\Tests\Integration\HTMLForm\HTMLFormFieldTestCase;
use WikimediaEvents\CreateAccount\HTMLNoScriptHiddenField;

/**
 * @covers \WikimediaEvents\CreateAccount\HTMLNoScriptHiddenField
 */
class HTMLNoScriptHiddenFieldTest extends HTMLFormFieldTestCase {
	/** @var string */
	protected $className = HTMLNoScriptHiddenField::class;

	public static function provideInputHtml(): iterable {
		yield [
			'params' => [ 'name' => 'test' ],
			'value' => 'foo',
			'expected' => '<noscript><input type="hidden" value="1" name="test"></noscript>'
		];
	}

	public static function provideInputCodex(): iterable {
		yield [
			'params' => [ 'name' => 'test' ],
			'value' => 'foo',
			'hasError' => false,
			'expected' => '<noscript><input type="hidden" value="1" name="test"></noscript>'
		];
	}

	public static function provideInputOOUI(): iterable {
		yield [
			'params' => [ 'name' => 'test' ],
			'value' => 'foo',
			// Idiom for "use the HTML version".
			'expected' => false
		];
	}

	public static function provideCodex(): iterable {
		yield [
			'params' => [ 'name' => 'test' ],
			'value' => 'foo',
			'expected' => '<div class="mw-htmlform-field-HTMLNoScriptHiddenField cdx-field">' .
				'<div class="cdx-field__control"><noscript><input type="hidden" value="1" name="test">' .
				'</noscript></div></div>',
		];
	}
}
