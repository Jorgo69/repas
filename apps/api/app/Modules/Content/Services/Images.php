<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Redessine et allège une image. Tout ce qui n'est pas l'image disparaît : position, date, contenu caché (décision 21).
 */

declare(strict_types=1);

namespace App\Modules\Content\Services;

use App\Shared\Errors\ApiException;
use finfo;
use Intervention\Image\Drivers\Vips\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageManagerInterface;
use Throwable;

final class Images
{
    /** Largeur et poids visé, en octets, de chaque taille publique. */
    public const SIZES = ['small' => [320, 15_000], 'medium' => [800, 60_000], 'large' => [1280, 120_000]];

    private const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /** Au-delà, l'image pourrait remplir la mémoire. */
    private const MAX_PIXELS = 40_000_000;

    /** Qualités essayées, de la meilleure à la plus basse encore lisible. */
    private const QUALITIES = [80, 72, 64, 56, 48];

    /**
     * Vérifie une image reçue et rend une copie propre.
     *
     * @throws ApiException 422 si ce n'est pas une vraie image JPEG, PNG ou WebP
     */
    public function clean(string $contents, int $maxSide = 1600): string
    {
        // Le type est lu dans le contenu, jamais dans le nom
        $size = @getimagesizefromstring($contents);
        if (! in_array((new finfo(FILEINFO_MIME_TYPE))->buffer($contents), self::TYPES, true) || $size === false) {
            throw ApiException::field('file', 'Envoyez une photo JPEG, PNG ou WebP.');
        }
        if ($size[0] < 200 || $size[1] < 200) {
            throw ApiException::field('file', 'Cette photo est trop petite.');
        }
        if ($size[0] * $size[1] > self::MAX_PIXELS) {
            throw ApiException::field('file', 'Cette photo est trop grande.');
        }
        // Envoi coupé : l'image s'ouvrirait, mais grise en bas. Une photo entière finit par ces deux octets
        if ($size[2] === IMAGETYPE_JPEG && (int) strrpos($contents, "\xFF\xD9") < strlen($contents) / 2) {
            throw ApiException::field('file', 'La photo est arrivée incomplète. Renvoyez-la.');
        }
        try {
            return $this->manager()->decodeBinary($contents)->orient()->scaleDown($maxSide, $maxSide)->encode(new WebpEncoder(88, strip: true))->toString();
        } catch (Throwable $error) {
            report($error);
            throw ApiException::field('file', 'Cette photo est illisible. Choisissez-en une autre.');
        }
    }

    /** Fabrique une taille, en baissant la qualité jusqu'au poids visé. */
    public function size(string $clean, string $name): string
    {
        [$width, $target] = self::SIZES[$name];
        $image = $this->manager()->decodeBinary($clean)->scaleDown(width: $width);
        $result = '';
        foreach (self::QUALITIES as $quality) {
            $result = $image->encode(new WebpEncoder($quality, strip: true))->toString();
            if (strlen($result) <= $target) {
                break;
            }
        }

        return $result;
    }

    /**
     * Empreinte de 64 bits : chaque bit dit si un point est plus clair que son voisin.
     * Deux copies allégées ou agrandies gardent presque la même.
     */
    public function fingerprint(string $clean): ?int
    {
        $image = $this->manager()->decodeBinary($clean)->grayscale()->resize(9, 8);
        $bits = 0;
        $ones = 0;
        for ($y = 0; $y < 8; $y++) {
            $left = $this->light($image->colorAt(0, $y)->toHex());
            for ($x = 1; $x < 9; $x++) {
                $here = $this->light($image->colorAt($x, $y)->toHex());
                $bits = ($bits << 1) | ($here > $left ? 1 : 0);
                $ones += $here > $left ? 1 : 0;
                $left = $here;
            }
        }

        // Image presque unie : son empreinte ressemblerait à toutes les autres
        return $ones < 6 || $ones > 58 ? null : $bits;
    }

    /** Clarté d'un point gris, écrit en hexadécimal. */
    private function light(string $hex): int
    {
        return (int) hexdec(substr(ltrim($hex, '#'), 0, 2));
    }

    private function manager(): ImageManagerInterface
    {
        return ImageManager::usingDriver(Driver::class);
    }
}
