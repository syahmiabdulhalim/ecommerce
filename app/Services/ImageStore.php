<?php

namespace App\Services;

use App\Models\Store;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

class ImageStore
{
    private const WIDTHS = ['sm' => 320, 'md' => 640, 'lg' => 1200];

    /** @return array{sm:string,md:string,lg:string} */
    public function storeProductImage(UploadedFile $file, Store $store): array
    {
        // mimetypes sniffs file content, not the client extension.
        Validator::make(['image' => $file], [
            'image' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
        ], ['image.*' => __('The image must be a JPEG, PNG or WebP file of at most 5 MB.')])->validate();

        $manager = ImageManager::usingDriver(Driver::class);
        $base = Str::uuid()->toString();
        $paths = [];

        foreach (self::WIDTHS as $key => $width) {
            // scaleDown never enlarges small images.
            $webp = $manager->decodePath($file->getRealPath())->scaleDown(width: $width)->encodeUsingFormat(Format::WEBP, quality: 80);
            $paths[$key] = "stores/{$store->id}/products/{$base}_{$key}.webp";
            Storage::disk('public')->put($paths[$key], (string) $webp);
        }

        return $paths;
    }

    public function deleteStoreFiles(Store $store): void
    {
        Storage::disk('public')->deleteDirectory("stores/{$store->id}");
    }
}
