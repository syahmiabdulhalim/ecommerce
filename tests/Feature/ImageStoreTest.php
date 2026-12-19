<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Services\ImageStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ImageStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_stores_three_webp_sizes(): void
    {
        Storage::fake('public');
        $store = Store::factory()->create();

        $paths = app(ImageStore::class)->storeProductImage(UploadedFile::fake()->image('a.jpg', 2000, 1500), $store);

        $this->assertSame(['sm', 'md', 'lg'], array_keys($paths));
        foreach ($paths as $p) {
            Storage::disk('public')->assertExists($p);
            $this->assertStringStartsWith("stores/{$store->id}/products/", $p);
            $this->assertStringEndsWith('.webp', $p);
        }
        $this->assertSame(1200, getimagesizefromstring(Storage::disk('public')->get($paths['lg']))[0]);
        $this->assertSame(320, getimagesizefromstring(Storage::disk('public')->get($paths['sm']))[0]);
    }

    public function test_does_not_upscale_small_images(): void
    {
        Storage::fake('public');
        $paths = app(ImageStore::class)->storeProductImage(UploadedFile::fake()->image('a.png', 400, 300), Store::factory()->create());

        $this->assertSame(400, getimagesizefromstring(Storage::disk('public')->get($paths['lg']))[0]);
    }

    public function test_rejects_non_image_and_oversize(): void
    {
        Storage::fake('public');
        $store = Store::factory()->create();

        foreach ([UploadedFile::fake()->create('a.pdf', 100, 'application/pdf'), UploadedFile::fake()->image('big.jpg', 100, 100)->size(6000)] as $f) {
            try {
                app(ImageStore::class)->storeProductImage($f, $store);
                $this->fail('Expected ValidationException');
            } catch (ValidationException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_delete_store_files_removes_folder(): void
    {
        Storage::fake('public');
        $store = Store::factory()->create();
        $paths = app(ImageStore::class)->storeProductImage(UploadedFile::fake()->image('a.jpg', 800, 600), $store);

        app(ImageStore::class)->deleteStoreFiles($store);

        Storage::disk('public')->assertMissing($paths['md']);
        $this->assertFalse(Storage::disk('public')->exists("stores/{$store->id}"));
    }

    public function test_rejects_corrupt_image_and_oversize_dimensions(): void
    {
        Storage::fake('public');
        $store = Store::factory()->create();
        $path = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($path, "\xFF\xD8\xFF\xE0".random_bytes(300));
        $corrupt = new UploadedFile($path, 'c.jpg', 'image/jpeg', null, true);

        foreach ([$corrupt, UploadedFile::fake()->image('wide.png', 8001, 10)] as $f) {
            try {
                app(ImageStore::class)->storeProductImage($f, $store);
                $this->fail('Expected ValidationException');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('image', $e->errors());
            }
        }
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
