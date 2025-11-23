<?php
declare(strict_types=1);

namespace KirizaNetwork\PlayerLangAPI\storage;

use poggit\libasynql\DataConnector;
use function count;

class Database{
	private static ?DataConnector $connector = null;
	/** @var array<string,?string> */
	private static array $cache = [];
	/** @var array<string,?string> */
	private static array $session = [];

	public static function init(DataConnector $connector) : void{
		self::$connector = $connector;
		self::$connector->executeGeneric("playerlang.init", [], function() : void{ });
	}

	public static function getCachedPlayerLang(string $uuid) : ?string{
		return self::$cache[$uuid] ?? null;
	}

	public static function getSessionLang(string $uuid) : ?string{
		return self::$session[$uuid] ?? null;
	}

	public static function setSessionLang(string $uuid, ?string $lang) : void{
		self::$session[$uuid] = $lang;
	}

	public static function setPlayerLang(string $uuid, ?string $lang) : void{
		self::$cache[$uuid] = $lang;
		unset(self::$session[$uuid]);
		if(self::$connector === null) return;
		if($lang === null){
			self::$connector->executeChange("playerlang.delete", ["uuid" => $uuid]);
			return;
		}
		self::$connector->executeChange("playerlang.set", ["uuid" => $uuid, "lang" => $lang]);
	}

	public static function loadPlayerLang(string $uuid, callable $callback) : void{
		if(self::$connector === null){
			$callback(null);
			return;
		}
		self::$connector->executeSelect("playerlang.get", ["uuid" => $uuid], function($rows) use ($uuid, $callback){
			if(array_key_exists($uuid, self::$cache)){
				$callback(self::$cache[$uuid] ?? null);
				return;
			}
			if(count($rows) === 0){
				self::$cache[$uuid] = null;
				$callback(null);
				return;
			}
			self::$cache[$uuid] = $rows[0]["lang"] ?? null;
			$callback(self::$cache[$uuid] ?? null);
		}, function($err) use ($callback){
			$callback(null);
		});
	}

	public static function close() : void{
		self::$connector?->close();
	}
}
