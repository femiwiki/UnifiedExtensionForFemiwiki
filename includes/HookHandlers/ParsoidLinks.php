<?php

namespace MediaWiki\Extension\UnifiedExtensionForFemiwiki\HookHandlers;

use MediaWiki\Config\Config;
use MediaWiki\Config\ServiceOptions;
use MediaWiki\Logger\LoggerFactory;
use MediaWiki\OutputTransform\ContentDOMTransformStage;
use MediaWiki\OutputTransform\Hook\OutputTransformFirstStageHook;
use MediaWiki\OutputTransform\OutputTransformStageHookTrait;
use MediaWiki\Parser\ParserOptions;
use MediaWiki\Parser\ParserOutput;
use Wikimedia\Parsoid\DOM\DocumentFragment;
use Wikimedia\Parsoid\DOM\Element;
use Wikimedia\Parsoid\DOM\Node;
use Wikimedia\Parsoid\Utils\DOMCompat;
use Wikimedia\Parsoid\Utils\DOMTraverser;

/**
 * Applies the link changes of Main to page bodies rendered by Parsoid.
 *
 * Parsoid builds links itself, so the HtmlPageLinkRendererEnd and LinkerMakeExternalLink
 * handlers in Main never see them. This stage makes the same changes on the DOM:
 * red links go to the page instead of the editor, and external links to this wiki
 * look like internal links.
 */
class ParsoidLinks extends ContentDOMTransformStage implements OutputTransformFirstStageHook {
	use OutputTransformStageHookTrait {
		onOutputTransformFirstStage as private runFirstStage;
	}

	public const CONSTRUCTOR_OPTIONS = [
		'CanonicalServer',
	];

	public function __construct( Config $mainConfig ) {
		parent::__construct(
			new ServiceOptions( self::CONSTRUCTOR_OPTIONS, $mainConfig ),
			LoggerFactory::getInstance( 'UnifiedExtensionForFemiwiki' ),
			transformBodyOnly: true
		);
	}

	/**
	 * @inheritDoc
	 */
	public function onOutputTransformFirstStage(
		ParserOutput &$parserOutput, ParserOptions $parserOptions
	): void {
		// Like the handlers in Main, stay out of core and other extensions' tests.
		// See https://github.com/femiwiki/UnifiedExtensionForFemiwiki/issues/23
		if ( defined( 'MW_PHPUNIT_TEST' ) ) {
			return;
		}
		$this->runFirstStage( $parserOutput, $parserOptions );
	}

	/**
	 * Output of the legacy parser already went through the handlers in Main.
	 *
	 * @inheritDoc
	 */
	public function shouldRun( ParserOutput $po, ParserOptions $popts, array $options = [] ): bool {
		return $po->getContentHolder()->isParsoidContent();
	}

	/**
	 * @inheritDoc
	 */
	public function transformDOM(
		DocumentFragment $df, ParserOutput $po, ParserOptions $popts, array &$options
	): DocumentFragment {
		$canonicalServer = $this->options->get( 'CanonicalServer' );
		$traverser = new DOMTraverser( false, false );
		$traverser->addHandler( 'a', static function ( Node $a ) use ( $canonicalServer ) {
			'@phan-var Element $a';
			$href = DOMCompat::getAttribute( $a, 'href' );
			if ( $href === null ) {
				return true;
			}
			$classList = DOMCompat::getClassList( $a );
			if ( $classList->contains( 'new' ) ) {
				$a->setAttribute( 'href', Main::redLinkToView( $href ) );
			} elseif ( $classList->contains( 'external' ) &&
				Main::isLocalUrl( $href, $canonicalServer )
			) {
				$classList->remove( 'external' );
				$a->removeAttribute( 'target' );
			}
			return true;
		} );
		$traverser->traverse( null, $df );
		return $df;
	}
}
