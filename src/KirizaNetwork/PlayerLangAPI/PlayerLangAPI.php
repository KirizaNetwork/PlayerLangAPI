<?php
declare(strict_types=1);

namespace KirizaNetwork\PlayerLangAPI;

use KirizaNetwork\PlayerLangAPI\command\LangCommand;
use KirizaNetwork\PlayerLangAPI\listener\PlayerJoinListener;
use KirizaNetwork\PlayerLangAPI\manager\LanguageManager;
use KirizaNetwork\PlayerLangAPI\storage\Database;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\DisablePluginException;
use pocketmine\plugin\PluginBase;
use poggit\libasynql\libasynql;
use Symfony\Component\Filesystem\Path;
use function rtrim;
use function str_replace;

class PlayerLangAPI extends PluginBase{
	private static ?PlayerLangAPI $instance;
	private LanguageManager $manager;

	public static function getInstance() : PlayerLangAPI{
		return self::$instance ?? throw new \RuntimeException("PlayerLangAPI is not enabled");
	}

	public function onEnable() : void{
		$this->saveDefaultConfig();
		$config = $this->getConfig();

		try{
			$database = libasynql::create($this, $config->get("database"), [
				"sqlite" => "sql/queries.sql",
				"mysql" => "sql/queries.sql"
			]);
			Database::init($database);
		}catch(\Throwable $e){
			$this->getLogger()->error("Failed to initialize libasynql: {$e->getMessage()}");
			throw new DisablePluginException();
		}

		foreach(['en.yml', 'id.yml', 'ms.yml', 'su.yml', 'jv.yml'] as $file){
			$this->saveResource("lang/global/$file");
		}

		$this->manager = new LanguageManager();
		self::$instance = $this;

		$this->registerFromYaml(null, Path::join($this->getDataFolder(), "lang/global/"));

		$this->getServer()->getPluginManager()->registerEvents(new PlayerJoinListener(), $this);
		$this->getServer()->getCommandMap()->register(LangCommand::create("playerlangapi", "lang"));
	}

	public function registerFromYaml(?PluginBase $plugin, string $path) : void{
		$name = $this->normalizePluginName($plugin);
		$this->getLogger()->info("Registering translations for '$name' from '$path'");

		$before = $this->manager->getAvailableLanguages($name);
		$this->manager->registerFromYaml($name, rtrim($path, "\\/") . DIRECTORY_SEPARATOR);
		$after = $this->manager->getAvailableLanguages($name);

		$new = array_values(array_diff($after, $before));
		$this->getLogger()->info("Languages available for '$name': " . implode(', ', $after));
		if(count($new) > 0){
			$this->getLogger()->info("New languages loaded for '$name': " . implode(', ', $new));
		}else{
			$this->getLogger()->info("No new languages loaded for '$name'");
		}
	}

	private function normalizePluginName(?PluginBase $plugin) : string{
		if($plugin === null) return "global";
		return $plugin->getName();
	}

	public function onDisable() : void{
		Database::close();
	}

	public function registerTranslations(?PluginBase $plugin, array $translations) : void{
		$name = $this->normalizePluginName($plugin);
		$this->getLogger()->info("Registering translations for '{$name}': " . implode(', ', array_keys($translations)));
		$this->manager->register($name, $translations);
	}

	public function translate(Player $player, ?PluginBase $plugin, string $key, array $params = []) : string{
		$uuid = $player->getUniqueId()->toString();
		$lang = Database::getSessionLang($uuid) ?? Database::getCachedPlayerLang($uuid);
		if($lang === null){
			$lang = $player->getLocale();
		}
		$text = $this->manager->translate($this->normalizePluginName($plugin), $key, $lang);
		if($text === null){
			return $key;
		}
		foreach($params as $k => $v){
			$text = str_replace($k, (string) $v, $text);
		}
		return $text;
	}

	/**
	 * Translate a key for a generic CommandSender (player or console).
	 * If the sender is a Player, we resolve using their language/session.
	 * Otherwise we resolve using 'global' and default to 'en'.
	 */
	public function translateForSender(CommandSender $sender, ?PluginBase $plugin, string $key, array $params = []) : string{
		if($sender instanceof Player){
			return $this->translate($sender, $plugin, $key, $params);
		}
		$text = $this->manager->translate($this->normalizePluginName($plugin), $key, 'en');
		if($text === null) return $key;
		foreach($params as $k => $v){
			$text = str_replace($k, (string) $v, $text);
		}
		return $text;
	}

	public function getPlayerLanguage(string $uuid) : ?string{
		return Database::getCachedPlayerLang($uuid);
	}

	public function setPlayerLanguage(string $uuid, ?string $lang) : void{
		Database::setPlayerLang($uuid, $lang);
	}

	public function getAvailableLanguages(?PluginBase $plugin) : array{
		return $this->manager->getAvailableLanguages($this->normalizePluginName($plugin));
	}

	/**
	 * Expose manager for advanced queries (read-only access to listing/resolution helpers).
	 */
	public function getManager() : LanguageManager{
		return $this->manager;
	}

	/**
	 * Return human-readable display name for a language code.
	 */
	public function getLanguageDisplayName(string $lang) : string{
		return $this->manager->getLanguageDisplayName($lang);
	}

	/**
	 * Return mapping code => human-readable name for all known languages.
	 */
	public function getAllAvailableLanguagesWithNames() : array{
		return $this->manager->getAllAvailableLanguagesWithNames();
	}

	public function hasLanguage(?PluginBase $plugin, string $lang) : bool{
		return $this->manager->hasLanguage($this->normalizePluginName($plugin), $lang);
	}

	public function resolveLanguage(?PluginBase $plugin, string $lang) : ?string{
		return $this->manager->resolveLanguage($this->normalizePluginName($plugin), $lang);
	}
}
