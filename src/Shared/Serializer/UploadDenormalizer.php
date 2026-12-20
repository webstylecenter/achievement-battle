<?php

declare(strict_types=1);

namespace AchievementBattle\Shared\Serializer;

use Override;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class UploadDenormalizer implements DenormalizerInterface
{
    #[Override]
    public function getSupportedTypes(?string $format): array
    {
        return [UploadedFile::class => true];
    }

    #[Override]
    public function supportsDenormalization(
        mixed $data,
        string $type,
        ?string $format = null,
        array $context = [],
    ): bool {
        return $type === UploadedFile::class;
    }

    /**
     * @throws \Symfony\Component\Serializer\Exception\NotNormalizableValueException
     */
    #[Override]
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): UploadedFile
    {
        return $data instanceof UploadedFile ? $data : throw new NotNormalizableValueException('Expected upload.');
    }
}
