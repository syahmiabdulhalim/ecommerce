<?php

namespace App\Services;

use App\Models\Store;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use RuntimeException;
use Throwable;

class ImageStore
{
    private const WIDTHS = ['sm' => 320, 'md' => 640, 'lg' => 1200];

    /** @param $dir overrides the per-store folder (template images must outlive any store's deleteStoreFiles). */
    /** @param $name a fixed file name instead of a random one (template photos, so a refresh overwrites rather than piles up). */
    /** @return array{sm:string,md:string,lg:string} */
    public function storeProductImage(UploadedFile $file, Store $store, ?string $dir = null, ?string $name = null): array
    {
        // mimetypes sniffs file content, not the client extension.
        Validator::make(['image' => $file], [
            'image' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'],
        ], ['image.*' => __('images.invalid')])->validate();

        try {
            // Decode once; downscale progressively (lg -> md -> sm). Nothing is written until all encodes succeed.
            $image = ImageManager::usingDriver(Driver::class)->decodePath($file->getRealPath());
            $encoded = [];
            foreach (array_reverse(self::WIDTHS, true) as $key => $width) {
                $encoded[$key] = (string) $image->scaleDown(width: $width)->encodeUsingFormat(Format::WEBP, quality: 80);
            }
        } catch (Throwable) {
            throw ValidationException::withMessages(['image' => __('images.invalid')]);
        }

        $base = $name ?? Str::uuid()->toString();
        $disk = Storage::disk('public');
        $paths = [];

        try {
            foreach (['sm', 'md', 'lg'] as $key) {
                $paths[$key] = ($dir ?? "stores/{$store->id}/products")."/{$base}_{$key}.webp";
                if (! $disk->put($paths[$key], $encoded[$key])) {
                    throw new RuntimeException("Could not write {$paths[$key]}");
                }
            }
        } catch (Throwable $e) {
            $disk->delete(array_values($paths));
            throw $e;
        }

        return $paths;
    }

    public function deleteStoreFiles(Store $store): void
    {
        Storage::disk('public')->deleteDirectory("stores/{$store->id}");
    }
}
