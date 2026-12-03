<?php
class domain {
	const Always = false;
	const OnlyThis = 'only-this';

	/**
	 * @return domain Cast the domain
	 */
	static function cast($item) {
		return $item;
	}

	public static $skipRest = false;

	static function includeAll() {
		$site = site::$current;
		$loadFirstAsSecond = false;
		if ($site) {
			$www = $site->folder == 'www' ? $site->path : pathinfo(pathinfo($site->path, PATHINFO_DIRNAME), PATHINFO_DIRNAME) . '/www';

			if (disk_is_dir(ALLSITESROOT . $www)) {
				disk_include_once(ALLSITESROOT . $www . '/domain.php');
				if (self::$current) {
					if (self::$current->skip)
						$loadFirstAsSecond = true;
					
				}
			}
		}

		$sheet = getSheet(DEFINED('DOMAINFILE') ? DOMAINFILE : AMADEUSSITEROOT . 'whois/network/domains.tsv', false);
		foreach ($sheet->rows as $item) {
			$site = $sheet->getValue($item, 'at');
			if (!disk_is_dir(ALLSITESROOT . $site)) continue;
			disk_include_once(ALLSITESROOT . $site . '/domain.php');
			if ($loadFirstAsSecond) {
				self::$all[self::$lastKey] = self::$known[self::$lastKey];
				$loadFirstAsSecond = false;
			}
			if (self::$current && self::$current->mainSites[0] == $site)
				self::$skipRest = true;
		}

		if (!self::$current && count(self::$all))
			self::$current = self::$all[self::$currentName = array_keys(self::$all)[0]];

		if (self::$current)
			self::$current->isCurrent = true;

		if (self::isDebugging(5)) showDebugging('domains', [
			'known' => array_keys(self::$known),
			'all' => array_keys(self::$all),
		], PleaseDie);
	}

	function getSitesOf($folder = '') {
		$generate = getQueryParameter(VARQueryGenerate) == 'sites';
		if ($generate || !disk_file_exists(self::$sitesFile)) return null;

		$sheet = getSheet(self::$sitesFile, 'domain');
		foreach ($sheet->group as $domain => $sites) {
			$fol = $this->folder;
			if (!is_dir(ALLSITESROOT . $fol)) continue;
			$main = arrayGroupBy();
		}
	}

	static function isDebugging($stage = '') {
		return getQueryParameter('domain') == 'debug' . $stage;
	}

	public function getSites($folder = '') {
		$items = [];
		if (variable('show-loop-only')) $items[] = ['text' => 'View Sites', 'link' => $this->getBaseInfo($folder)];
		if ($folder) $folder .= '/';

		if (!disk_is_dir($path = ALLSITESROOT . $this->folder . $folder)) {
			showDebugging('getSites() - folder missing: ', $path);
			return [];
		}

		$search = _skipNodeFiles(scandir($path), ONLYFOLDERS);

		foreach ($search as $item) {
			$site = site::getInfo($where = $this->folder . $folder . $item, $this);
			if (!$site) {
				if (DEFINED('NOSITEERRORS')) continue;
				if (is_local() || self::isDebugging()) showDebugging('couldnt get site info: ', $where, PleaseDie, IncludeTrace);
			}
			$items[] = $site;
		}

		return $items;
	}

	private static $sites = ['#domain	folder	site	main	name	byline	' .
		'iconName	local-url	live-url	sections	description'];
	
	static function saveSites() {
		if (!is_local()) showDebugging('nice try', 'illegal operation', PleaseDie);
		$file = str_replace('.tsv', '.gen.tsv', self::$sitesFile);
		file_put_contents($file, implode(NEWLINE, self::$sites));
	}

	function saveEntry() {
		if (!is_local()) showDebugging('nice try', 'illegal operation', PleaseDie);
		$file = ALLSITESROOT . $this->mainSites[0] . '/sites==.php';
		$op = ['<?php', 'return ['];
		foreach ($this->subFolders as $fol) {
			$fols = _skipExcludedFiles(disk_scandir(ALLSITESROOT . $this->folder . '/' . $fol), EXCLUDENAMES, ONLYFOLDERS);
			$op[] = "	'" . $fol . "' => ['" . implode("', '", $fols) . "'],";
		}
		$op[] = '];';
		file_put_contents($file, implode(NEWLINE, $op));
		echo colors::div('saved Entries: '  . $file, colors::warning) . BRNL;
	}

	static function mainSiteRelpath() {
		if (is_local() || !self::$current) return '';
		return self::$current->mainSites[0] . '/';
	}

	/**
	 * @var domain[] All domains
	 */
	static $all = [];

	/**
	 * @var domain[] All Known domains
	 */
	static $known = [];

	/**
	 * @var domain Current domain
	 */
	static $current;

	static $lastKey;

	static function resetCurrent($path) {
		self::$current = null;

		foreach (self::$known as $key => $item) {
			$item->isCurrent = false;
			if (contains($path, $item->key)) {
				self::$current = $item;
				self::$currentName = $key;
			}
		}

		if (!self::$current && count(self::$all))
			self::$current = self::$all[self::$currentName = array_keys(self::$all)[0]];

		if (self::$current) {
			self::$current->isCurrent = true;

			unset(self::$all[self::$currentName]);
			self::$all = array_merge([self::$currentName => self::$current], self::$all);
		}
	}

	static function add(string $key, string $folder, bool | string $skipRule, domain $item) {
		$path = DEFINED('ALLSITENAME') ? ALLSITENAME : (DEFINED('SITEPATH') ? SITEPATH : false);
		$last = textUtil::last($key); //do before making windows safe
		$key = textUtil::windowsSafe($key);

		$match = $path && contains($path, $key); //doesnt handle substring collision
		//showDebugging('domain::add()', [$path, $key, $match ? 'match' : 'no match']);

		if ($skipRule && $skipRule != self::OnlyThis && !$match && !DEFINED('ALLSITENAME')) return;

		//let it be the last matching one
		if ($match) {
			self::$current = $item;
			if (!DEFINED('NETWORKPATH'))
				DEFINE('NETWORKPATH', $folder);
		}

		$item->hasRule = is_string($skipRule);
		if ($skipRule == self::OnlyThis) $item->only = true;

		self::$lastKey = $last;
		self::$known[$last] = $item;

		if (self::$skipRest) return;

		$keep = !$item->only || ($item->only && $match);
		if ($keep)
			self::$all[$last] = $item;

		if ($match && $item->skip) self::$skipRest = true;
	}

	static function remove(string $key) {
		if (!isset(self::$all[$key])) return;
		unset(self::$all[$key]);
	}

	public static string $currentName = '';

	public string $currentSubfolder = '';

	public string $key;
	public bool $skip = false;
	public bool $only = false;
	public bool $hasRule = false;
	public bool $isCurrent = false;

	public string $siteFolder = '';

	public string $folder;
	public string $heading;
	public string $local;
	public string $live;
	public string $localBase;
	public string $liveBase;
	public array $mainSites;
	public array | bool $subFolders;

	//TODO: fix this hack
	public function prepareMainSite($site) {
		$site = substr($site, strlen($this->folder));
		if (!contains($site, '/')) return;
		$bits = explode('/', $site);
		$this->currentSubfolder = $bits[0];
	}

	public function __construct(array $vars, array $mainSites, $subFolders = []) {
		$this->folder = $vars['folder'];
		$this->key = textUtil::removeSlash($this->folder, textUtil::end);
		$this->heading = $vars['heading'];
		$this->local = $vars['local'];
		$this->live = $vars['live'];
		$this->localBase = $vars['local-base'];
		$this->liveBase = $vars['live-base'];
		foreach ($mainSites as $ix => $val) {
			if (contains($val, '%folder%'))
				$val = replaceItems($val, ['folder' => $this->folder], WRAPREPLACE);

			if (endsWith($val, '/'))
				$val = textUtil::removeSlash($val, textUtil::end);

			$mainSites[$ix] = $val;
		}
		$this->mainSites = $mainSites;
		$this->subFolders = $subFolders;
	}

	public function getBaseInfo($folder, $where = site::auto) {
		$format = site::is_local($where) ? $this->localBase : $this->liveBase;
		return replaceItems($format, ['subfol' => $folder], WRAPREPLACE);
	}

	public function getSiteInfo($folder, $site, $where = site::auto) {
		$format = site::is_local($where) ? $this->local : $this->live;
		return replaceItems($format, ['subfol' => $folder, 'site' => $site], WRAPREPLACE);
	}
}
