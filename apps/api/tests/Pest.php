<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:03
 *
 * @ Description: Réglages communs des tests : base remise à zéro à chaque test Feature.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mardi 29 Décembre 2026 22:25
 */

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Jcupitt\Vips\Image;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
pest()->extend(TestCase::class)->in('Unit');

/** Dessine une photo différente selon la graine, avec une position GPS factice cachée dedans. */
function photo(int $seed = 1, int $width = 1200, int $height = 900): UploadedFile
{
    // Quelques taches de gris, étirées : assez de formes pour avoir une empreinte
    $jpeg = Image::gaussnoise(12, 9, ['seed' => $seed, 'mean' => 128, 'sigma' => 60])->resize($width / 12, ['vscale' => $height / 9])->cast('uchar')->writeToBuffer('.jpg[Q=92]');
    // Commentaire JPEG : tout ce qui n'est pas l'image doit disparaître
    $hidden = 'GPS 6.3703,2.3912';

    return UploadedFile::fake()->createWithContent('photo.jpg', substr($jpeg, 0, 2)."\xFF\xFE".pack('n', strlen($hidden) + 2).$hidden.substr($jpeg, 2).'<?php echo 1;');
}
