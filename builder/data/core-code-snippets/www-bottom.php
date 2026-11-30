<?php
doToBuffering(1);

echo getSnippet('links', CORESNIPPET);
echo cbCloseAndOpen(cssUX::container);

printH1InDivider('Our Domains');
echo getLink('Domain Health', replaceNetworkUrls('%urlOf-spring%') . 'health/domains/', bootstrapAndUX::buttonLarge(bootstrapAndUX::danger, bootstrapAndUX::space));
echo getLink('All Projects', replaceNetworkUrls('%urlOf-root%') . 'projects/', bootstrapAndUX::buttonLarge(bootstrapAndUX::warning, bootstrapAndUX::space));
$btn = bootstrapAndUX::factory(bootstrapAndUX::success, bootstrapAndUX::primary);
foreach (domain::$known as $item) {
	$site = site::getInfo($at = $item->mainSites[0], $item);
	if (!$site) echo 'missing: ' . $at;
	else echo getLink($site->getImage('icon') . ' ' . $site->name, $site->getUrl(), $btn->yesNobutton($item->folder == domain::$current->folder, bootstrapAndUX::space));
}
contentBox('end');

runFeature(features::explore);
if (variable(VARSafeName) == 'amadeusweb' && nodeIs(SITEHOME))
	variables(['boxes' => true]);
if (domain::$currentName != 'amadeusweb')
	variables(['domains-to-loop' => [domain::$current]]);
network_menu(function($item) { showSite($item); });

$result = doToBuffering(2);
doToBuffering(3);
return $result;
