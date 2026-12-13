<?php

declare(strict_types=1);

namespace AchievementBattle\Shared\Serializer;

use AchievementBattle\Admin\Enum\Setting;
use Override;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Serializer\Encoder\DecoderInterface;
use Symfony\Component\Serializer\Exception\NotEncodableValueException;

final readonly class MultipartDecoder implements DecoderInterface
{
    public function __construct(private RequestStack $requests)
    {
    }

    #[Override]
    public function supportsDecoding(string $format): bool
    {
        return $format === 'multipart';
    }

    /** @return array<string,mixed> */
    #[Override]
    public function decode(string $data, string $format, array $context = []): array
    {
        $request = $this->requests->getCurrentRequest() ?? throw new NotEncodableValueException();
        $fields = [];
        foreach ($request->request->all() as $name => $raw) {
            if (!is_string($name) || !is_string($raw)) {
                throw new NotEncodableValueException('Invalid form field.');
            }
            $setting = Setting::tryFrom($name);
            $fields[$name] = match (true) {
                $setting !== null => $setting->parse($raw),
                $name === 'ignored', $name === 'reset', str_starts_with($name, 'reset_portrait_')
                    => filter_var($raw, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE)
                        ?? throw new NotEncodableValueException('Invalid checkbox.'),
                default => $raw,
            };
        }

        foreach ($request->files->all() as $name => $file) {
            if (is_string($name) && $file !== null) {
                $fields[$name] = $file;
            }
        }

        return $fields;
    }
}
