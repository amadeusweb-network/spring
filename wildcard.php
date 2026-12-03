<?php
DEFINE('SKIPBOOTSTRAP', true);
include_once __DIR__ . '/entry.php';

$site = DEFINED('SITEINFO') ? SITEINFO : [
	'name' => isset($_GET['name']) ? $_GET['name'] : explode('.', $_SERVER['HTTP_HOST'])[0],
	'domain' => SITEDOMAIN,
];

$rootPath = realpath(__DIR__ . '/../') . '/';

$folder = isset($site['folder']) ? $site['folder'] : false;
if ($folder) {
	$path = $rootPath . $folder . '/' . $site['name'];
	if (is_dir($path . '/www')) $path .= '/www';
	DEFINE('SITEPATH', $path);
}

domain::includeAll();

if (!isset(domain::$known[$site['domain']])) {
	echo 'Unknown Domain: <b>' . $site['domain'] . '</b><br /><br />Domains:<pre>';
	print_r(array_keys(domain::$all));
	die('</pre>');
}

$domain = domain::$known[$site['domain']];
$domain::$currentName = $site['name'];

if (!$folder && count($domain->subFolders)) {
	$fol = $rootPath . $domain->folder;
	$found = false;
	foreach ($domain->subFolders as $item) {
		if (is_dir($fol . $item . '/' . $site['name'])) {
			$domain->siteFolder = $item . '/';
			$found = true;
			break;
		}
	}
	if (!$found) die($site['name'] . ' not found in: ' . $fol);
	$folder = $domain->folder . $domain->siteFolder;
}

if (!DEFINED('SITEPATH'))
	define('SITEPATH', $rootPath . $folder . '/' . domain::$currentName);

domain::resetCurrent(SITEPATH);

if (DEFINED('SKIPBOOTSTRAP'))
	before_bootstrap();

$loader = ALLSITESROOT . domain::$current->mainSites[0] . '/loader.php';
if (disk_file_exists($loader)) disk_include_once($loader);

runFrameworkFile('site/begin');
