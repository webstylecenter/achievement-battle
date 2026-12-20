<?php

declare(strict_types=1);

namespace AchievementBattle\Shared\Serializer;

use AchievementBattle\Admin\Enum\Setting;
use Override;
use Symfony\Component\HttpFoundation\File\UploadedFile;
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

    /**
     * @return array<string,bool|float|int|string|UploadedFile>
     * @throws \Symfony\Component\HttpFoundation\Exception\BadRequestException
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     * @throws \Symfony\Component\Serializer\Exception\NotEncodableValueException
     */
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
                $setting !== null && !$setting->decimal() => (int) $setting->parse($raw),
                $setting !== null => $setting->parse($raw),
                $name === 'ignored', $name === 'reset', str_starts_with($name, 'reset_portrait_')
                    => filter_var($raw, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE)
                        ?? throw new NotEncodableValueException('Invalid checkbox.'),
                $name === 'gameId' => filter_var($raw, FILTER_VALIDATE_INT) !== false
                    ? (int) $raw : throw new NotEncodableValueException('Invalid Steam AppID.'),
                default => $raw,
            };
        }

        foreach ($request->files->all() as $name => $file) {
            if ($file === null) {
                continue;
            }
            if (!is_string($name) || !$file instanceof UploadedFile) {
                throw new NotEncodableValueException('Expected a single file.');
            }
            $fields[$name] = $file;
        }

        return $fields;
    }
}
