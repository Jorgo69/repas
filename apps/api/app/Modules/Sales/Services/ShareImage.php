<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:32
 *
 * @ Description: Dessine l'image à partager : statut WhatsApp en hauteur, ou aperçu d'un lien en largeur (décision 07).
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:14
 */

declare(strict_types=1);

namespace App\Modules\Sales\Services;

use App\Modules\Content\Models\StoredFile;
use App\Modules\Content\Services\Photos;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleDish;
use Jcupitt\Vips\Image;

final class ShareImage
{
    private const PLUM = [122, 20, 69];

    private const MAIZE = '#f2b705';

    /** Largeur, hauteur totale, hauteur de la photo. */
    private const FORMATS = ['status' => [1080, 1920, 1080], 'link' => [1200, 630, 300]];

    public function __construct(private readonly Photos $photos) {}

    /**
     * Rend l'image en JPEG, lisible par tous les téléphones.
     *
     * @param  'status'|'link'  $format
     */
    public function draw(Sale $sale, string $format): string
    {
        [$width, $height, $photoHeight] = self::FORMATS[$format];
        $tall = $format === 'status';
        $canvas = Image::black($width, $height)->add(self::PLUM)->cast('uchar')->copy(['interpretation' => 'srgb']);
        $photo = $this->photo($sale, $width, $photoHeight);
        if ($photo !== null) {
            $canvas = $canvas->insert($photo, 0, 0);
        }
        $lines = $sale->dishes->take($tall ? 3 : 1)->map(static fn (SaleDish $line): string => $line->dish->name.'  '.number_format($line->price, 0, ',', "\u{00A0}")."\u{00A0}F")->all();
        $more = $sale->dishes->count() - count($lines);
        $days = $sale->slots->where('is_closed', false)->map(static fn ($slot): string => $slot->starts_at->setTimezone(Calendar::ZONE)->settings(['locale' => 'fr'])->isoFormat('dddd'))->unique()->implode(', ');
        $scale = $tall ? 1.0 : 0.72;
        $y = $photoHeight + ($tall ? 60 : 28);
        foreach ([
            [$sale->shop->name, 44 * $scale, '#ffffff'],
            [implode("\n", $lines).($more > 0 ? "\net {$more} autre".($more > 1 ? 's' : '') : ''), 62 * $scale, '#ffffff'],
            ['Commandez avant '.Calendar::say($sale->closes_at), 46 * $scale, self::MAIZE],
            [($sale->allows_delivery ? 'Livré ' : 'À retirer ').$days, 40 * $scale, '#ffffff'],
        ] as [$text, $size, $color]) {
            $label = $this->text($text, (int) $size, $color, $width - 120);
            $canvas = $canvas->composite2($label, 'over', ['x' => 60, 'y' => $y]);
            $y += $label->height + (int) (34 * $scale);
        }
        if ($tall) {
            $link = $this->text(preg_replace('#^https?://#', '', (string) config('app.web_url')).'/vente/'.$sale->slug, 34, '#ffffff', $width - 120);
            $canvas = $canvas->composite2($link, 'over', ['x' => 60, 'y' => $height - $link->height - 70]);
        }

        return $canvas->flatten()->writeToBuffer('.jpg', ['Q' => 85, 'strip' => true]);
    }

    /** Photo du premier plat qui en a une, recadrée. */
    private function photo(Sale $sale, int $width, int $height): ?Image
    {
        $ids = $sale->dishes->flatMap(static fn (SaleDish $line): array => [$line->dish->photo_file_id, $line->dish->template?->photo_file_id])->filter()->values();
        $files = StoredFile::query()->findMany($ids)->keyBy('id');
        foreach ($ids as $id) {
            $file = $files->get($id);
            $contents = $file === null ? null : ($this->photos->readPublished($file, 'large') ?? $this->photos->readPublished($file, 'medium') ?? $this->photos->readPublished($file, 'small'));
            if ($contents !== null) {
                $photo = Image::thumbnail_buffer($contents, $width, ['height' => $height, 'crop' => 'centre'])->colourspace('srgb');

                // Sans transparence, « flatten » enlèverait une couleur
                return $photo->hasAlpha() ? $photo->flatten() : $photo;
            }
        }

        return null;
    }

    /** Texte en couleur, coupé à la largeur donnée. Le nom vient de la vendeuse : aucun code n'y est lu. */
    private function text(string $text, int $size, string $color, int $width): Image
    {
        $safe = htmlspecialchars($text, ENT_QUOTES | ENT_XML1);

        return Image::text("<span foreground=\"{$color}\">{$safe}</span>", ['font' => "DejaVu Sans Bold {$size}", 'width' => $width, 'rgba' => true, 'dpi' => 72]);
    }
}
