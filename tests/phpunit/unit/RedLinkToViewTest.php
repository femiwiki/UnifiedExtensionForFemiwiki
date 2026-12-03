<?php

namespace MediaWiki\Extension\UnifiedExtensionForFemiwiki\Tests\Unit;

use MediaWiki\Extension\UnifiedExtensionForFemiwiki\HookHandlers\Main;
use MediaWikiUnitTestCase;

/**
 * @group UnifiedExtensionForFemiwiki
 * @covers \MediaWiki\Extension\UnifiedExtensionForFemiwiki\HookHandlers\Main::redLinkToView
 */
class RedLinkToViewTest extends MediaWikiUnitTestCase {

	public static function provideHrefs() {
		return [
			'red link' => [
				'/index.php?title=%EC%97%86%EB%8A%94&action=view&redlink=1',
				'/index.php?title=%EC%97%86%EB%8A%94&action=edit&redlink=1',
			],
			'extra query' => [
				'/index.php?title=A&preload=B&action=view&redlink=1',
				'/index.php?title=A&preload=B&action=edit&redlink=1',
			],
			'fragment' => [
				'/index.php?title=A&action=view&redlink=1#x',
				'/index.php?title=A&action=edit&redlink=1#x',
			],
			'edit link that is not a red link' => [
				'/index.php?title=A&action=edit',
				'/index.php?title=A&action=edit',
			],
			'special page' => [
				'/w/Special:Upload?wpDestFile=A.png',
				'/w/Special:Upload?wpDestFile=A.png',
			],
			'no query' => [
				'/w/A',
				'/w/A',
			],
		];
	}

	/**
	 * @dataProvider provideHrefs
	 */
	public function testRedLinkToView( string $expected, string $href ) {
		$this->assertSame( $expected, Main::redLinkToView( $href ) );
	}
}
