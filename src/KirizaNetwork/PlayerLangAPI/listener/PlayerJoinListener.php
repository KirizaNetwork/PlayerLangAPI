<?php
declare(strict_types=1);

namespace KirizaNetwork\PlayerLangAPI\listener;

use KirizaNetwork\PlayerLangAPI\PlayerLangAPI;
use KirizaNetwork\PlayerLangAPI\storage\Database;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\Server;

class PlayerJoinListener implements Listener{
	/** @priority LOWEST */
	public function onPlayerJoin(PlayerJoinEvent $ev) : void{
		$player = $ev->getPlayer();
		$uuidRaw = $player->getUniqueId()->getBytes();
		Database::loadPlayerLang($player->getUniqueId()->toString(), function($lang) use ($uuidRaw) : void{
			$player = Server::getInstance()->getPlayerByRawUUID($uuidRaw);
			if($lang !== null || $player === null){
				return;
			}
			$locale = $player->getLocale();
			$api = PlayerLangAPI::getInstance();
			$resolved = $api->resolveLanguage(null, $locale);
			if($resolved !== null){
				Database::setSessionLang($player->getUniqueId()->toString(), $resolved);
				return;
			}
			// fallback to en
			Database::setSessionLang($player->getUniqueId()->toString(), 'en');
		});
	}
}
