<?php
global $networkUrls;
$networkUrls = [];

function addNetworkUrl($site, $url) {
	global $networkUrls;
	$networkUrls[URLOFPREFIX . $site] = $url;
}

function replaceNetworkUrls($html) {
	global $networkUrls;
	if (empty($networkUrls)) return $html; //assumes will be called again in render
	if ($html === PleaseDie) showDebugging(22, $networkUrls, true);
	if (!contains($html, URLOFPREFIX) || empty($networkUrls)) return $html;
	//if (endsWith($html, '%')) showDebugging(23, [$html, $networkUrls], PleaseDie);
	return replaceItems($html, $networkUrls, WRAPREPLACE);
}

function getSiteKey($site, $suffix = '') { return '%' . URLOFPREFIX . $site . '%' . $suffix; }
function getSiteUrl($site, $suffix = '') { return replaceNetworkUrls(getSiteKey($site)) . $suffix; }

function getSpecialUrl($name) {
	if ($name == 'root')
		return getSiteUrl(SITEROOT);
	else if ($name == 'signup')
		return getSiteUrl(SITEROOT, 'services/signup/');
	else if ($name == 'smithy')
		return getSiteUrl(SITESPRING, NODESTART . '/');
	else throw new Error('Unknown SpecialUrl: ' . $name);
}

function getWhatIsLink($name) {
	return getLink('&nbsp;' . $name . '&nbsp;', getSiteUrl(SITESPRING) . '#todo/what-is/cdn/', 'rounded-2 p-1 text-black fw-bolder bg-info');
}

class site {
	/**
	 * @var site Current site
	 */
	static $current;

	/**
	 * @return site Cast the site
	 */
	static function cast($item) {
		return $item;
	}

	static function getFolder($relativePath) {
		//todo - slashes to text
		$bits = explode(DIRECTORY_SEPARATOR, _makeSlashesConsistent($relativePath));
		return array_pop($bits);
	}

	static function getPrefix($relativePath, &$file) {
		if (!defined('ALLSITESDATA') || !in_array($f = site::getFolder($relativePath), ALLSITESNAMES))
			return '';

		$file = ALLSITESDATA;
		return $f . '_';
	}

	static function is_local($where = self::auto) {
		return ($where == self::auto && is_local()) || $where == self::local;
	}

	static function urlKey($where = self::auto) {
		return (self::is_local($where) ? self::local : self::live) . self::urlSuffix;
	}

	const auto = 'auto';
	const local = 'local';
	const live = 'live';
	const urlSuffix = '-url';

	public string $siteName;
	public string $byline;

	public string $description;
	public string $notes;
	public string $year;
	public string $sections;

	public string $key;
	public string $name;

	public string $expectedLocalUrl;
	public string $localUrl;
	public string $liveUrl;
	public string $assetUrl;

	public string $path;
	public string $folder;
	public string $parentFolder = '';

	public function __construct(sheet $site, $relativePath, $prefix = '') {
		$this->key = $site->getValue($site->firstOfGroup($prefix . VARSafeName), 'value');
		$this->name = $site->getValue($site->firstOfGroup($prefix . VARIconName), 'value');

		$this->siteName = $site->getValue($site->firstOfGroup($prefix . 'name'), 'value');
		$this->byline = $site->getValue($site->firstOfGroup($prefix . VARByline), 'value');

		$this->expectedLocalUrl = 'http://localhost/' . str_replace('\\', '/', $relativePath) . '/';
		$this->localUrl = $site->getValue($site->firstOfGroup($prefix . 'local-url'), 'value');
		$this->liveUrl = $site->getValue($site->firstOfGroup($prefix . 'live-url'), 'value');
		$this->folder = self::getFolder($this->path = $relativePath);
		$this->parentFolder = pathinfo(pathinfo($relativePath, PATHINFO_DIRNAME), PATHINFO_FILENAME);

		$this->description = $site->getValue($site->firstOfGroup($prefix . 'description', '', false), 'value', VAREMPTY, false, BOOLNo);
		$this->notes = $site->getValue($site->firstOfGroup($prefix . 'notes', '', false), 'value', VAREMPTY, false, BOOLNo);
		$this->year = $site->getValue($site->firstOfGroup($prefix . 'year'), 'value');
		$this->sections = $site->getValue($site->firstOfGroup($prefix . 'sections'), 'value');
	}
	
	function linkDomain(domain $domain = null) {
		$use = is_live() && $domain && $this->folder != 'www' && !contains($domain->folder, $this->parentFolder);
		if (domain::isDebugging(4) && $use) showDebugging('linkDomain()', [$this->path, $this->parentFolder, $this, $domain], PleaseDie, IncludeTrace);

		$this->assetUrl = $use
			? $domain->getBaseInfo($this->parentFolder) . $this->folder . '/'
			: $this->getUrl();

		return $this;
	}

	static $cols = 'name	description	info';

	function asItem($key, $menu) {
		return [
			'name' => '<a href="' . $this->getUrl($key) . '" target="_blank">' . $this->name . '</a>',
			'description' => $this->description . ($this->notes ? '<hr />' : '') . $this->notes,
			'info' => $this->folder . ' (' . $this->year . ') in <b>' . $menu . '</b><br />' .
				'<u>Sections</u>: ' . $this->sections,
		];
	}

	function getUrl(string $where = self::auto) {
		return self::is_local($where) ? $this->localUrl : $this->liveUrl;
	}

	private const image = '<img src="%src%-%what%.png" %attrs% />';

	function getImage($what = 'icon', $attrs = 'width="40"') {
		return replaceItems(self::image, ['src' => $this->assetUrl . $this->key, 'what' => $what, 'attrs' => $attrs], WRAPREPLACE);
	}

	static function getInfo($relativePath, domain $domain = null) : site | bool {
		$key = 'siteInfo_' . str_replace('/', '_', $relativePath);
		$result = variable($key);
		if ($result) return $result;

		$file = ALLSITESROOT . $relativePath . '/data/site.tsv';
		$prefix = site::getPrefix($relativePath, $file);
		//showDebugging('site::getInfo()', [site::getFolder($relativePath), $relativePath, $file, $prefix]);

		//need the check again as it may be called from subsites/
		if (!sheetExists($file)) {
			if (variable('RaiseSiteErrors')) showDebugging('site::getInfo()', ['missing for' => $relativePath, 'TSV missing' => $file], PleaseDie, IncludeTrace);
			return false;
		}

		$site = (new site(getSheet($file, 'key'), $relativePath, $prefix))->linkDomain($domain);

		//TODO: addNetworkUrl($relativePath, $site->getUrl($urlKey));
		if (count(domain::$all)) variable($key, $site);
		return $site;
	}
}

function getSiteLink($relativePath, domain $domain) {
	$site = site::getInfo($relativePath, $domain);
	if (!$site) return 'missing: ' . $relativePath;
	return getLink($site->siteName, $site->getUrl());
}

function getUrlFrom($relativePath, $where = site::auto) {
	$result = site::getInfo($relativePath, null); //assumes already set in dawn menu
	if (!$result) return '#missing-' . $relativePath;
	return $result->getUrl($where);
}
