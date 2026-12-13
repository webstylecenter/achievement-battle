<?php

declare(strict_types=1);

namespace AchievementBattle\Admin;

use AchievementBattle\Admin\Dto\Preferences;
use AchievementBattle\CacheRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final readonly class Settings
{
    private string $key;

    public function __construct(
        private CacheRepository $cache,
        #[Autowire('%kernel.secret%')] string $secret,
    ) {
        $this->key = hash('sha256', 'battle-config:' . $secret, true);
    }

    public function load(): Preferences
    {
        $settings = array_filter($this->cache->read('preferences') ?? [], 'is_string');
        if (isset($settings['STEAM_API_KEY'])) {
            $encrypted = sodium_base642bin($settings['STEAM_API_KEY'], SODIUM_BASE64_VARIANT_ORIGINAL);
            $nonce = substr($encrypted, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $settings['STEAM_API_KEY'] = sodium_crypto_secretbox_open(
                substr($encrypted, strlen($nonce)),
                $nonce,
                $this->key,
            ) ?: throw new \RuntimeException('Unable to decrypt Steam key.');
        }

        $key = $settings['STEAM_API_KEY'] ?? null;
        $language = $settings['STEAM_LANGUAGE'] ?? null;
        unset($settings['STEAM_API_KEY'], $settings['STEAM_LANGUAGE']);

        return new Preferences($key, $language, $settings);
    }

    public function save(Preferences $preferences): void
    {
        $values = $preferences->storage();
        if (isset($values['STEAM_API_KEY'])) {
            if (!preg_match('/^[a-f0-9]{32}$/iD', $values['STEAM_API_KEY'])) {
                throw new BadRequestHttpException('Invalid Steam API key.');
            }
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $values['STEAM_API_KEY'] = base64_encode(
                $nonce . sodium_crypto_secretbox($values['STEAM_API_KEY'], $nonce, $this->key)
            );
        }

        $this->cache->write('preferences', $values);
    }
}
