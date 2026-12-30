<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:39
 *
 * @ Description: Range les fichiers : en attente et privés sur un disque fermé, publics seulement une fois acceptés.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 01:39
 */

declare(strict_types=1);

namespace App\Modules\Content\Services;

use App\Modules\Content\Enums\FilePurpose;
use App\Modules\Content\Enums\ReviewState;
use App\Modules\Content\Models\StoredFile;
use App\Shared\Errors\ApiException;
use App\Shared\Settings\Settings;
use Illuminate\Contracts\Filesystem\Cloud;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

final class Photos
{
    /** Durée d'un lien vers une image privée. */
    private const LINK_MINUTES = 10;

    public function __construct(private readonly Images $images, private readonly Settings $settings) {}

    /**
     * Garde une image reçue. Une photo publique attend son contrôle ; une pièce est chiffrée tout de suite.
     *
     * @throws ApiException 422 image refusée
     */
    public function store(UploadedFile $upload, FilePurpose $purpose, ?string $userId): StoredFile
    {
        $max = $this->settings->int('photo_max_mb');
        if (! $upload->isValid() || $upload->getSize() > $max * 1024 * 1024) {
            throw ApiException::field('file', "Cette photo dépasse {$max} Mo.");
        }
        // Une pièce garde plus de détails : il faut pouvoir la lire
        $clean = $this->images->clean((string) $upload->getContent(), $purpose->isPublic() ? 1600 : 2000);
        $id = (string) Str::uuid7();
        if ($purpose->isPublic()) {
            $this->closed()->put($this->path($id, 'source'), $clean);
            $this->closed()->put($this->path($id, 'small'), $this->images->size($clean, 'small'));
        } else {
            $this->closed()->put($this->path($id, 'private'), Crypt::encryptString($clean));
        }

        return StoredFile::query()->create([
            'id' => $id, 'purpose' => $purpose, 'visibility' => $purpose->isPublic() ? 'public' : 'private', 'user_id' => $userId,
            'review_state' => $purpose->isPublic() ? ReviewState::Checking : ReviewState::Published,
            'fingerprint' => $this->images->fingerprint($clean), 'size_bytes' => strlen($clean),
        ]);
    }

    /**
     * Vérifie qu'une photo appartient bien à la personne qui veut s'en servir.
     *
     * @throws ApiException 422 photo inconnue, d'une autre personne ou refusée
     */
    public function mine(string $id, string $userId, FilePurpose $purpose, string $field): StoredFile
    {
        return StoredFile::query()->where('user_id', $userId)->where('purpose', $purpose)->where('review_state', '<>', ReviewState::Refused)->find($id)
            ?? throw ApiException::field($field, 'Renvoyez cette photo.');
    }

    /** Image propre encore en attente, pour l'analyse. */
    public function source(StoredFile $file): ?string
    {
        return $this->closed()->get($this->path($file->id, 'source'));
    }

    /** Fabrique les tailles qui manquent. */
    public function prepareSizes(StoredFile $file, string $source): void
    {
        foreach (['medium', 'large'] as $size) {
            $this->closed()->put($this->path($file->id, $size), $this->images->size($source, $size));
        }
    }

    /** Rend la photo publique et efface l'original. */
    public function publish(StoredFile $file): void
    {
        $bytes = 0;
        foreach (array_keys(Images::SIZES) as $size) {
            $content = (string) $this->closed()->get($this->path($file->id, $size));
            $this->open()->put($this->path($file->id, $size), $content);
            $bytes += strlen($content);
        }
        $file->update(['review_state' => ReviewState::Published, 'refusal_reason' => null, 'size_bytes' => $bytes]);
        $this->closed()->deleteDirectory('photos/'.$file->id);
    }

    /** Refuse la photo : la fiche et sa raison restent, les images partent. */
    public function refuse(StoredFile $file, string $reason): void
    {
        $file->update(['review_state' => ReviewState::Refused, 'refusal_reason' => $reason]);
        $this->closed()->deleteDirectory('photos/'.$file->id);
        $this->open()->deleteDirectory('photos/'.$file->id);
    }

    /** Efface une photo qui ne sert à rien, images et fiche. */
    public function forget(StoredFile $file): void
    {
        $file->delete();
        $this->closed()->deleteDirectory('photos/'.$file->id);
        $this->open()->deleteDirectory('photos/'.$file->id);
    }

    /**
     * Adresses publiques d'une photo acceptée.
     *
     * @return array{small: string, medium: string|null, large: string|null}|null
     */
    public function urls(?StoredFile $file): ?array
    {
        if ($file?->visibility !== 'public' || $file->review_state !== ReviewState::Published) {
            return null;
        }
        $url = fn (string $size): string => $this->open()->url($this->path($file->id, $size));

        return ['small' => $url('small'), 'medium' => $url('medium'), 'large' => $url('large')];
    }

    /**
     * Adresses publiques de plusieurs photos, en une seule lecture.
     *
     * @param  list<string|null>  $ids
     * @return array<string, array{small: string, medium: string|null, large: string|null}|null>
     */
    public function urlsOf(array $ids): array
    {
        return StoredFile::query()->findMany(array_filter($ids))->mapWithKeys(fn (StoredFile $file) => [$file->id => $this->urls($file)])->all();
    }

    /** Lien court vers une image fermée, pour son auteur ou l'équipe. */
    public function privateUrl(StoredFile $file, string $size = 'small'): ?string
    {
        if ($file->review_state === ReviewState::Refused) {
            return null;
        }
        $size = $file->visibility === 'private' ? 'private' : $size;
        // Une taille pas encore prête : la petite, elle, l'est toujours
        $size = $size === 'private' || $this->closed()->exists($this->path($file->id, $size)) ? $size : 'small';

        return rtrim((string) config('app.url'), '/').URL::temporarySignedRoute('files.private', now()->addMinutes(self::LINK_MINUTES), ['id' => $file->id, 'size' => $size], absolute: false);
    }

    /** Contenu d'une photo publiée, pour la redessiner. */
    public function readPublished(StoredFile $file, string $size): ?string
    {
        return $file->review_state === ReviewState::Published && $file->visibility === 'public' ? $this->open()->get($this->path($file->id, $size)) : null;
    }

    /** Contenu d'une image fermée. */
    public function read(string $id, string $size): ?string
    {
        $content = $this->closed()->get($this->path($id, $size));

        return $content !== null && $size === 'private' ? Crypt::decryptString($content) : $content;
    }

    private function path(string $id, string $size): string
    {
        return "photos/{$id}/{$size}.webp";
    }

    private function closed(): Filesystem
    {
        return Storage::disk('local');
    }

    private function open(): Cloud
    {
        /** @var Cloud $disk */
        $disk = Storage::disk('public');

        return $disk;
    }
}
