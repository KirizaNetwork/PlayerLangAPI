<?php
declare(strict_types=1);

namespace KirizaNetwork\PlayerLangAPI\command;

use KirizaNetwork\PlayerLangAPI\PlayerLangAPI;
use KirizaNetwork\PlayerLangAPI\storage\Database;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\command\overload\OverloadBuilder;
use pocketmine\command\overload\StringParameter;
use pocketmine\permission\DefaultPermissions;
use pocketmine\permission\Permission;
use pocketmine\permission\PermissionManager;
use pocketmine\player\Player;
use function implode;

final class LangCommand{
	private function __construct(){
	}

	public static function create(string $namespace, string $name) : Command{
		$everyoneRoot = PermissionManager::getInstance()->getPermission(DefaultPermissions::ROOT_USER);
		DefaultPermissions::registerPermission(new Permission("playerlangapi.command"), [$everyoneRoot]);
		return new Command(
			$namespace,
			$name,
			OverloadBuilder::make()
				->executor([], "playerlangapi.command", self::list(...))
				->executor(["reset"], "playerlangapi.command", self::reset(...))
				->executor(["set", new StringParameter("langCode", "language code")], "playerlangapi.command", self::set(...))
				->build(),
			"Change your language"
		);
	}

	private static function list(CommandSender $sender) : void{
		$api = PlayerLangAPI::getInstance();
		$map = $api->getAllAvailableLanguagesWithNames();
		$parts = [];
		foreach($map as $code => $name){
			$parts[] = "$code ($name)";
		}
		$sender->sendMessage($api->translateForSender($sender, null, 'lang.list', ['{list}' => implode(', ', $parts)]));
	}

	private static function reset(CommandSender $sender) : void{
		if(!$sender instanceof Player){
			$sender->sendMessage(PlayerLangAPI::getInstance()->translateForSender($sender, null, 'command.players_only'));
			return;
		}
		$api = PlayerLangAPI::getInstance();
		Database::setPlayerLang($sender->getUniqueId()->toString(), null);
		$sender->sendMessage($api->translate($sender, null, 'lang.reset'));
	}

	private static function set(CommandSender $sender, string $code) : void{
		if(!$sender instanceof Player){
			$sender->sendMessage(PlayerLangAPI::getInstance()->translateForSender($sender, null, 'command.players_only'));
			return;
		}
		$api = PlayerLangAPI::getInstance();
		$resolved = $api->getManager()->resolveLanguageAll($code) ?? $api->resolveLanguage(null, $code);
		if($resolved === null){
			$all = array_keys($api->getAllAvailableLanguagesWithNames());
			$normReq = strtolower(str_replace('-', '_', $code));
			foreach($all as $candidate){
				if(strtolower(str_replace('-', '_', $candidate)) === $normReq){
					$resolved = $candidate;
					break;
				}
			}
		}
		if($resolved === null){
			$map = $api->getAllAvailableLanguagesWithNames();
			$parts = [];
			foreach($map as $c => $n){
				$parts[] = "$c ($n)";
			}
			$sender->sendMessage($api->translateForSender($sender, null, 'lang.unknown', ['{code}' => $code, '{list}' => implode(', ', $parts)]));
			return;
		}
		Database::setPlayerLang($sender->getUniqueId()->toString(), $resolved);
		Database::setSessionLang($sender->getUniqueId()->toString(), $resolved);
		$display = $api->getLanguageDisplayName($resolved);
		$sender->sendMessage($api->translate($sender, null, 'lang.set', ['{lang}' => $display]));
	}
}
