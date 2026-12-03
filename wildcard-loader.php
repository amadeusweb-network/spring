<?php

$name = isset($_GET['name']) ? $_GET['name'] : explode('.', $_SERVER['HTTP_HOST'])[0];
if (!isset(ALLSITES[$name])) die('Unknown Site: ' . $name);

$path = ALLSITES[$name];
if ($path == 'www') {
	$parent = in_array($name, ROOTDOMAINS) ? '' : DOMAINPARENT;
	DEFINE('SITEINFO', ['name' => 'www', 'domain' => $name, 'folder' => $parent . $name]);
} else {
	$parent = in_array($path, ROOTDOMAINS) ? '' : DOMAINPARENT;
	$bits = explode('/', $path);
	DEFINE('SITEINFO', ['name' => $name, 'domain' => $bits[0], 'folder' => $parent . $path]);
}

include_once __DIR__ . '/wildcard.php';
