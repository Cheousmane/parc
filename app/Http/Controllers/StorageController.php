<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sert les fichiers du disque « public » (photos d'équipements et de
 * changements) sans dépendre du lien symbolique public/storage.
 *
 * Sur certains déploiements Windows/XAMPP, public/storage est un lien cassé
 * ou non autorisé par Apache : les URL /storage/... renvoient alors 403.
 * Cette route lit directement storage/app/public et fonctionne partout.
 */
class StorageController extends Controller
{
    public function show(string $path): StreamedResponse
    {
        // Refuse les tentatives de remontée de répertoire.
        abort_unless(
            preg_match('#^[A-Za-z0-9_\-./]+$#', $path) === 1 && !str_contains($path, '..'),
            404
        );

        $disk = Storage::disk('public');

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            // Les noms de fichiers sont aléatoires : le contenu ne change jamais.
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
