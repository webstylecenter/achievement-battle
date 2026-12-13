<?php

declare(strict_types=1);

namespace AchievementBattle\Admin;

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

    /** @return array<string,string> */
    public function values(): array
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

        return $settings;
    }

    /** @param array<string,string> $values */
    public function save(array $values): void
    {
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
