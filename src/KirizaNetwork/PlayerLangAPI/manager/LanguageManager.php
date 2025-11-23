<?php
declare(strict_types=1);

namespace KirizaNetwork\PlayerLangAPI\manager;

use pocketmine\utils\Config;
use function array_keys;
use function array_merge;
use function array_unique;
use function array_values;
use function explode;
use function is_array;
use function is_dir;
use function pathinfo;
use function scandir;
use function str_replace;
use function strtolower;
use function strtoupper;

class LanguageManager{
	private array $catalogues = [];

	/**
	 * Partial mapping of language codes to human-readable names. Add names as needed.
	 * Keys are lowercase ISO language codes (without region).
	 *
	 * TODO: Use config file for this
	 */
	private static array $displayNames = [
		"en" => "English",
		"id" => "Indonesian",
		"jv" => "Javanese",
		"ms" => "Malay",
		"su" => "Sundanese",
		"fr" => "French",
		"de" => "German",
		"es" => "Spanish",
		"pt" => "Portuguese",
		"zh" => "Chinese",
		"ja" => "Japanese",
		"ko" => "Korean",
		// add more as needed
	];

	/**
	 * Return a human-readable name for a language code. If not known, return the code itself.
	 */
	public function getLanguageDisplayName(string $lang) : string{
		$candidates = $this->buildCandidates($lang);
		foreach($candidates as $candidate){
			$base = str_contains($candidate, '_') ? explode('_', $candidate, 2)[0] : $candidate;
			$base = strtolower($base);
			if(isset(self::$displayNames[$base])){
				if(str_contains($candidate, '_')){
					$parts = explode('_', $candidate, 2);
					$region = strtoupper($parts[1]);
					return self::$displayNames[$base] . " ($region)";
				}
				return self::$displayNames[$base];
			}
		}
		$pretty = str_replace(['_', '-'], ' ', $lang);
		return ucwords($pretty);
	}

	/**
	 * Get mapping code => display name for all registered languages.
	 */
	public function getAllAvailableLanguagesWithNames() : array{
		$result = [];
		foreach($this->getAllAvailableLanguages() as $code){
			$result[$code] = $this->getLanguageDisplayName($code);
		}
		return $result;
	}

	public function registerFromYaml(string $plugin, string $folder) : void{
		if(!is_dir($folder)) return;
		$files = scandir($folder);
		foreach($files as $file){
			if(pathinfo($file, PATHINFO_EXTENSION) !== 'yml') continue;
			$lang = pathinfo($file, PATHINFO_FILENAME);
			$config = new Config($folder . DIRECTORY_SEPARATOR . $file, Config::YAML);
			$data = $config->getAll();
			$this->register($plugin, [$lang => $data]);
		}
	}

	public function register(string $plugin, array $translations) : void{
		if(!isset($this->catalogues[$plugin])) $this->catalogues[$plugin] = [];
		foreach($translations as $lang => $data){
			if(!isset($this->catalogues[$plugin][$lang])) $this->catalogues[$plugin][$lang] = [];
			$this->catalogues[$plugin][$lang] = array_merge($this->catalogues[$plugin][$lang], $this->flatten($data));
		}
	}

	private function flatten(array $data, string $prefix = '') : array{
		$result = [];
		foreach($data as $k => $v){
			$key = $prefix === '' ? $k : ($prefix . '.' . $k);
			if(is_array($v)){
				$result = array_merge($result, $this->flatten($v, $key));
			}else{
				$result[$key] = (string) $v;
			}
		}
		return $result;
	}

	public function translate(string $plugin, string $key, string $lang) : ?string{
		$candidates = $this->buildCandidates($lang);

		foreach($candidates as $candidate){
			if(isset($this->catalogues[$plugin][$candidate][$key])) return $this->catalogues[$plugin][$candidate][$key];
		}
		if($plugin !== 'global' && isset($this->catalogues['global'])){
			foreach($candidates as $candidate){
				if(isset($this->catalogues['global'][$candidate][$key])) return $this->catalogues['global'][$candidate][$key];
			}
		}
		return null;
	}

	private function buildCandidates(string $lang) : array{
		$candidates = [];
		$orig = $lang;
		$alt = str_replace('-', '_', $orig);
		$candidates[] = $orig;
		if($alt !== $orig) $candidates[] = $alt;

		if(str_contains($alt, '_')){
			[$lng, $reg] = explode('_', $alt, 2);
			$candidates[] = strtolower($lng) . '_' . strtoupper($reg);
			$candidates[] = strtolower($alt);
			$candidates[] = strtolower($lng);
		}else{
			$candidates[] = strtolower($alt);
		}

		$candidates[] = 'en';
		return array_values(array_unique($candidates));
	}

	/**
	 * Normalize a language code for comparison: lowercase, underscores instead of dashes.
	 */
	private function normalizeCode(string $code) : string{
		return strtolower(str_replace('-', '_', $code));
	}

	public function getAvailableLanguages(string $plugin) : array{
		$own = isset($this->catalogues[$plugin]) ? array_keys($this->catalogues[$plugin]) : [];
		if($plugin !== 'global' && isset($this->catalogues['global'])){
			$own = array_values(array_unique(array_merge($own, array_keys($this->catalogues['global']))));
		}
		return $own;
	}

	/**
	 * Return a merged list of all languages known across all plugins (including global).
	 */
	public function getAllAvailableLanguages() : array{
		$langs = [];
		foreach($this->catalogues as $map){
			$langs = array_merge($langs, array_keys($map));
		}
		return array_values(array_unique($langs));
	}

	/**
	 * Resolve language code among all registered plugins (returns the resolved candidate or null).
	 */
	public function resolveLanguageAll(string $lang) : ?string{
		$candidates = $this->buildCandidates($lang);
		foreach($candidates as $candidate){
			foreach($this->catalogues as $map){
				foreach(array_keys($map) as $k){
					if($this->normalizeCode($k) === $this->normalizeCode($candidate)) return $k;
				}
			}
		}
		return null;
	}

	public function hasLanguage(string $plugin, string $lang) : bool{
		$candidates = $this->buildCandidates($lang);
		foreach($candidates as $candidate){
			if(isset($this->catalogues[$plugin])){
				foreach(array_keys($this->catalogues[$plugin]) as $k){
					if($this->normalizeCode($k) === $this->normalizeCode($candidate)) return true;
				}
			}
		}
		if($plugin !== 'global' && isset($this->catalogues['global'])){
			foreach($candidates as $candidate){
				foreach(array_keys($this->catalogues['global']) as $k){
					if($this->normalizeCode($k) === $this->normalizeCode($candidate)) return true;
				}
			}
		}
		return false;
	}

	public function resolveLanguage(string $plugin, string $lang) : ?string{
		$candidates = $this->buildCandidates($lang);
		foreach($candidates as $candidate){
			if(isset($this->catalogues[$plugin])){
				foreach(array_keys($this->catalogues[$plugin]) as $k){
					if($this->normalizeCode($k) === $this->normalizeCode($candidate)) return $k;
				}
			}
		}
		if($plugin !== 'global' && isset($this->catalogues['global'])){
			foreach($candidates as $candidate){
				foreach(array_keys($this->catalogues['global']) as $k){
					if($this->normalizeCode($k) === $this->normalizeCode($candidate)) return $k;
				}
			}
		}
		return null;
	}
}
