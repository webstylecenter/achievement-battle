<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final readonly class Images
{
    public function __construct(private string $rootDirectory)
    {
    }

    /**
     * @throws \Random\RandomException
     * @throws \RuntimeException
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    public function store(UploadedFile $upload): string
    {
        if (!$upload->isValid() || $upload->getSize() > 5 * 1024 * 1024) {
            throw new BadRequestHttpException('Upload failed or exceeds 5 MiB.');
        }
        $size = @getimagesize($upload->getPathname());
        if (
            !$size || !in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $size[0] * $size[1] > 12000000
        ) {
            throw new BadRequestHttpException('Expected JPG, PNG or WebP up to 12 MP.');
        }
        $image = @imagecreatefromstring($upload->getContent());
        if (!$image) {
            throw new BadRequestHttpException('Invalid image.');
        }
        $directory = $this->rootDirectory . '/public/uploads';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Cannot create uploads directory.');
        }
        $name = bin2hex(random_bytes(16)) . '.webp';
        imagepalettetotruecolor($image);
        imagesavealpha($image, true);
        if (!imagewebp($image, $directory . '/' . $name, 90)) {
            throw new RuntimeException('Cannot save image.');
        }

        return '/uploads/' . $name;
    }
}
