<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author https://github.com/BetterAltayBedrock by JoseLuisHD
 *
 *
*/

declare(strict_types=1);

namespace pocketmine\network\mcpe\auth;

use OpenSSLAsymmetricKey;
use PHPUnit\Framework\TestCase;
use pocketmine\network\mcpe\auth\task\FetchJwksTask;
use pocketmine\network\mcpe\auth\validator\OdicValidator;
use pocketmine\network\mcpe\JwtUtils;
use ReflectionMethod;
use function base64_encode;
use function file_put_contents;
use function json_encode;
use function openssl_pkey_get_details;
use function openssl_pkey_new;
use function openssl_sign;
use function sys_get_temp_dir;
use function tempnam;
use function time;
use function unlink;
use const OPENSSL_ALGO_SHA256;
use const OPENSSL_KEYTYPE_EC;

class OdicValidatorTest extends TestCase{

	private const ISSUER = "https://issuer.example/";

	/** The service publishes its key as a JWK, and the modulus of an RSA key always has its first bit set. */
	public function testAcceptsATokenSignedWithAPublishedKey() : void{
		$serviceKey = self::createServiceKey();
		$playerKey = openssl_pkey_new(["ec" => ["curve_name" => "secp384r1"], "private_key_type" => OPENSSL_KEYTYPE_EC]);
		self::assertNotFalse($playerKey);

		$token = JwtToken::parse(self::createServiceToken($serviceKey, [
			"aud" => OdicValidator::MOJANG_AUDIENCE,
			"iss" => self::ISSUER,
			"exp" => time() + 60,
			"cpk" => base64_encode(JwtUtils::emitDerPublicKey($playerKey))
		]));
		$clientData = JwtUtils::create(["alg" => "ES384"], ["ServerAddress" => "x"], $playerKey);

		$rsa = openssl_pkey_get_details($serviceKey)["rsa"];
		$pem = (new ReflectionMethod(FetchJwksTask::class, "createPemFromModulusAndExponent"))
			->invoke(null, JwtUtils::b64UrlEncode($rsa["n"]), JwtUtils::b64UrlEncode($rsa["e"]));

		$result = (new OdicValidator($token, $clientData, $pem, self::ISSUER))->validate();
		self::assertNull($result->getError());
		self::assertTrue($result->isAuthenticated());

		self::assertFalse((new OdicValidator($token, $clientData, $pem, "https://other.example/"))->validate()->isAuthenticated());
	}

	public function testRefusesAKeyThatCannotBeRead() : void{
		$token = JwtToken::parse(self::createServiceToken(self::createServiceKey(), ["exp" => time() + 60]));
		$result = (new OdicValidator($token, "", "no key", self::ISSUER))->validate();
		self::assertFalse($result->isAuthenticated());
		self::assertNotNull($result->getError());
	}

	private static function createServiceKey() : OpenSSLAsymmetricKey{
		//OpenSSL creates RSA keys only with a configuration file, which PHP for Windows does not find by itself
		$configurationFile = tempnam(sys_get_temp_dir(), "ssl");
		self::assertNotFalse($configurationFile);
		file_put_contents($configurationFile, "[req]\ndistinguished_name = name\n[name]\n");
		$key = openssl_pkey_new(["private_key_bits" => 2048, "config" => $configurationFile]);
		unlink($configurationFile);
		self::assertNotFalse($key);

		return $key;
	}

	/** @param mixed[] $claims */
	private static function createServiceToken(OpenSSLAsymmetricKey $serviceKey, array $claims) : string{
		$signedText = JwtUtils::b64UrlEncode((string) json_encode(["alg" => "RS256", "kid" => "1"])) . "." . JwtUtils::b64UrlEncode((string) json_encode($claims));
		self::assertTrue(openssl_sign($signedText, $signature, $serviceKey, OPENSSL_ALGO_SHA256));

		return $signedText . "." . JwtUtils::b64UrlEncode($signature);
	}
}
