<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Admin\Dto\Preferences;
use AchievementBattle\Repositories\BattleRecordRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final readonly class Settings
{
    private string $key;

    public function __construct(
        private BattleRecordRepository $cache,
        #[Autowire('%kernel.secret%')] string $secret,
    ) {
        $this->key = hash('sha256', 'battle-config:' . $secret, true);
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \SodiumException
     */
    public function load(): Preferences
    {
        $record = json_decode($this->cache->read('preferences') ?? '{}', true, 512, JSON_THROW_ON_ERROR);
        $settings = [];
        foreach (is_array($record) ? $record : [] as $name => $value) {
            if (is_string($name) && is_string($value)) {
                $settings[$name] = $value;
            }
        }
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

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \Random\RandomException
     * @throws \SodiumException
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    public function save(Preferences $preferences): void
    {
        $data = $preferences->storage();
        $values = $data->values;
        if ($data->language !== null) {
            $values['STEAM_LANGUAGE'] = $data->language;
        }
        if ($data->apiKey !== null) {
            $values['STEAM_API_KEY'] = $data->apiKey;
        }
        if (isset($values['STEAM_API_KEY'])) {
            if (!preg_match('/^[a-f0-9]{32}$/iD', $values['STEAM_API_KEY'])) {
                throw new BadRequestHttpException('Invalid Steam API key.');
            }
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $values['STEAM_API_KEY'] = base64_encode(
                $nonce . sodium_crypto_secretbox($values['STEAM_API_KEY'], $nonce, $this->key)
            );
        }

        $this->cache->write('preferences', json_encode($values, JSON_THROW_ON_ERROR));
    }
}
