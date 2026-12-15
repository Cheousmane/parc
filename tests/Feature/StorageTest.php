<?php

namespace Tests\Feature;

use App\Models\EquipmentChange;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_uploaded_photo_is_served_through_the_media_route(): void
    {
        Storage::fake('public');
        // En-tête minimal d'un fichier WebP (RIFF + WEBP) pour que finfo
        // détecte bien le type MIME.
        Storage::disk('public')->put('changements/photo-test.webp', "RIFF\x04\x00\x00\x00WEBP");

        $this->get('/media/changements/photo-test.webp')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');
    }

    public function test_a_missing_photo_returns_404(): void
    {
        Storage::fake('public');

        $this->get('/media/changements/inexistant.webp')->assertNotFound();
    }

    public function test_path_traversal_is_rejected(): void
    {
        Storage::fake('public');

        $this->get('/media/changements/../../.env')->assertNotFound();
    }

    public function test_photo_url_points_to_the_media_route(): void
    {
        $change = new EquipmentChange(['photo' => 'changements/photo-test.webp']);

        $this->assertSame('/media/changements/photo-test.webp', $change->photo_url);
    }
}
