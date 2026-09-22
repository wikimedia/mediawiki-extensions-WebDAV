<?php

use MediaWiki\MediaWikiServices;
use MediaWiki\Revision\RevisionRecord;
use MediaWiki\Revision\SlotRecord;
use MediaWiki\Title\Title;

class WebDAVPageFile extends Sabre\DAV\File {

	/**
	 * @var Sabre\DAV\Collection
	 */
	protected $oParent = null;

	/**
	 * @var Title
	 */
	protected $oTitle = null;

	/**
	 * @var WikiPage
	 */
	protected $oWikiPage = null;

	/**
	 * @var User
	 */
	protected $user = null;

	/**
	 * @param Sabre\DAV\Collection $parent
	 * @param Title $title
	 */
	public function __construct( $parent, $title ) {
		$this->oParent = $parent;
		$this->oTitle = $title;
		$this->oWikiPage = MediaWikiServices::getInstance()->getWikiPageFactory()->newFromTitle( $title );

		$this->user = RequestContext::getMain()->getUser();
	}

	/**
	 * @return Title
	 */
	public function getTitle() {
		return $this->oTitle;
	}

	/**
	 * @return WikiPage
	 */
	public function getWikiPage() {
		return $this->oWikiPage;
	}

	/**
	 * @return string
	 */
	public function getName() {
		// We always get the lowest possible part
		return str_replace( ' ', '_', $this->getTitle()->getSubpageText() ) . '.wiki';
		// $winfilename = iconv( 'cp1252','utf-8', $this->oTitle->getText() );
		// return urlencode( $winfilename ).'.wiki';
	}

	/**
	 * @return string
	 */
	public function get() {
		$content = $this->getWikiPage()->getContent();
		return ( $content instanceof TextContent ) ? $content->getText() : '';
	}

	/**
	 * @return int
	 */
	public function getSize() {
		return $this->getTitle()->getLength();
	}

	/**
	 * @return int
	 */
	public function getLastModified() {
		return (int)wfTimestamp( TS_UNIX, $this->getTitle()->getTouched() );
	}

	/**
	 * This is similar to WebDAVFileFile implementation. Common base class?
	 * @param string $name The WikiPage SUBPAGE TEXT! With '.wiki' extension
	 * @throws Sabre\DAV\Exception\Forbidden
	 */
	public function setName( $name ) {
		// cut off '.wiki' file extension
		$trimmedName = substr( $name, 0, -5 );
		$targetTitle = Title::makeTitle(
			$this->getTitle()->getNamespace(),
			$trimmedName
		);
		// @phan-suppress-next-line PhanUndeclaredMethod
		$result = $this->getTitle()->moveTo( $targetTitle );
		if ( !$result === true ) {
			$msg = 'Error moving page ' . $this->getTitle()->getPrefixedText() .
				' to ' . $targetTitle->getPrefixedText();
			wfDebugLog( 'WebDAV', __CLASS__ . ': ' . $msg );
			throw new Sabre\DAV\Exception\Forbidden( $msg );
		}
	}

	/**
	 * @throws Sabre\DAV\Exception\Forbidden
	 */
	public function delete() {
		$reason = wfMessage( 'webdav-default-delete-comment' )->plain();
		$deletePage = MediaWikiServices::getInstance()->getDeletePageFactory()->newDeletePage(
			$this->getWikiPage(),
			RequestContext::getMain()->getUser()
		);
		$deleteStatus = $deletePage->deleteIfAllowed( $reason );

		if ( !$deleteStatus->isOk() ) {
			$msg = 'Error deleting page ' . $this->getTitle()->getPrefixedText();
			wfDebugLog( 'WebDAV', __CLASS__ . ': ' . $msg );
			throw new Sabre\DAV\Exception\Forbidden( $msg );
		}
	}

	/**
	 * @param resource $data
	 */
	public function put( $data ) {
		$content = ContentHandler::makeContent(
			stream_get_contents( $data ),
			$this->getTitle()
		);
		$wikiPage = $this->getWikiPage();

		$comment = CommentStoreComment::newUnsavedComment(
			wfMessage( 'webdav-default-edit-comment' )->plain()
		);

		$updater = $wikiPage->newPageUpdater( $this->user );
		$updater->setContent( SlotRecord::MAIN, $content );
		$newRevision = $updater->saveRevision( $comment );

		if ( $newRevision instanceof RevisionRecord === false ) {
			$msg = 'Error editing page ' . $this->getTitle()->getPrefixedText();
			wfDebugLog( 'WebDAV', __CLASS__ . ': ' . $msg );
			throw new Sabre\DAV\Exception\Forbidden( $msg );
		}
	}
}
