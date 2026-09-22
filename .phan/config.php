<?php

$cfg = require __DIR__ . '/../vendor/mediawiki/mediawiki-phan-config/src/config.php';

$cfg['suppress_issue_types'][] = 'MediaWikiNoEmptyIfDefined';
$cfg['suppress_issue_types'][] = 'PhanParamTooFewInPHPDoc';
$cfg['suppress_issue_types'][] = 'PhanPluginSimplifyExpressionBool';
$cfg['suppress_issue_types'][] = 'PhanThrowTypeAbsent';

$cfg['directory_list'] = array_merge(
	$cfg['directory_list'],
	[
		'vendor/sabre/',
	]
);

$cfg['exclude_analysis_directory_list'] = array_merge(
	$cfg['exclude_analysis_directory_list'],
	[
		'vendor/sabre/',
	]
);

return $cfg;
