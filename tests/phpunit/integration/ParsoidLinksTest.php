<?php

namespace MediaWiki\Extension\UnifiedExtensionForFemiwiki\Tests\Integration;

use DOMDocument;
use MediaWiki\Config\HashConfig;
use MediaWiki\Extension\UnifiedExtensionForFemiwiki\HookHandlers\Main;
use MediaWiki\Extension\UnifiedExtensionForFemiwiki\HookHandlers\ParsoidLinks;
use MediaWiki\Parser\ParserOptions;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Title\Title;
use MediaWikiIntegrationTestCase;

/**
 * @group UnifiedExtensionForFemiwiki
 * @group Database
 * @covers \MediaWiki\Extension\UnifiedExtensionForFemiwiki\HookHandlers\ParsoidLinks
 * @covers \MediaWiki\Extension\UnifiedExtensionForFemiwiki\HookHandlers\Main::isLocalUrl
 */
class ParsoidLinksTest extends MediaWikiIntegrationTestCase {

	private const SERVER = 'https://femiwiki.example';

	private function newStage(): ParsoidLinks {
		return new ParsoidLinks( new HashConfig( [ 'CanonicalServer' => self::SERVER ] ) );
	}

	private function parseWithParsoid( string $wikitext ): ParserOutput {
		$parser = $this->getServiceContainer()->getParsoidParserFactory()->create();
		return $parser->parse(
			$wikitext, Title::newFromText( 'ParsoidLinksTest' ), ParserOptions::newFromAnon()
		);
	}

	private function transform( ParserOutput $po ): string {
		$options = [];
		$stage = $this->newStage();
		$popts = ParserOptions::newFromAnon();
		$this->assertTrue( $stage->shouldRun( $po, $popts ) );
		$stage->transform( $po, $popts, $options );
		return $po->getContentHolderText();
	}

	public function testRedLinkGoesToView() {
		$html = $this->transform( $this->parseWithParsoid( '[[ParsoidLinksTest missing page]]' ) );

		$this->assertStringContainsString( 'action=view&amp;redlink=1', $html );
		$this->assertStringNotContainsString( 'action=edit', $html );
	}

	/**
	 * @param string $html
	 * @return string[] Classes of each link, keyed by its href
	 */
	private static function linkClasses( string $html ): array {
		$doc = new DOMDocument();
		$doc->loadHTML( '<?xml encoding="utf-8"?><body>' . $html . '</body>', LIBXML_NOERROR );
		$classes = [];
		foreach ( $doc->getElementsByTagName( 'a' ) as $a ) {
			$classes[$a->getAttribute( 'href' )] = $a->getAttribute( 'class' );
		}
		return $classes;
	}

	public function testLinkToThisWikiLooksInternal() {
		$html = $this->transform( $this->parseWithParsoid(
			'[' . self::SERVER . '/w/A here] [https://example.org/ there]'
		) );

		$this->assertSame( [
			self::SERVER . '/w/A' => 'text',
			'https://example.org/' => 'external text',
		], self::linkClasses( $html ) );
	}

	public function testSkipsLegacyParserOutput() {
		$po = $this->getServiceContainer()->getParserFactory()->getInstance()->parse(
			'[[ParsoidLinksTest missing page]]',
			Title::newFromText( 'ParsoidLinksTest' ),
			ParserOptions::newFromAnon()
		);

		$this->assertFalse( $this->newStage()->shouldRun( $po, ParserOptions::newFromAnon() ) );
	}

	public static function provideIsLocalUrl() {
		yield 'this wiki' => [ true, self::SERVER . '/w/A' ];
		yield 'other site' => [ false, 'https://example.org/w/A' ];
		yield 'relative' => [ false, './A' ];
	}

	/**
	 * @dataProvider provideIsLocalUrl
	 */
	public function testIsLocalUrl( bool $expected, string $url ) {
		$this->assertSame(
			$expected,
			Main::isLocalUrl( $url, self::SERVER )
		);
	}
}
