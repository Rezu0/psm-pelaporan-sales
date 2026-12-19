<?php

namespace App\Services;

use App\Models\Report;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

class ReportImageService
{
    private ImageManager $manager;

    public function __construct()
    {
        $this->manager = ImageManager::usingDriver(Driver::class);
    }

    public function store(Report $report, array $files): void
    {
        foreach ($files as $file) {
            $name = Str::uuid().'.jpg';
            $dir  = 'reports/'.now()->format('Y/m');
            $src  = $file->getRealPath();

            // File utama: maksimal lebar 1600px, JPEG kualitas 80
            $main = (string) $this->manager
                ->decodePath($src)
                ->scaleDown(width: 1600)
                ->encodeUsingFormat(Format::JPEG, quality: 80);

            // Thumbnail: lebar 320px, kualitas 70 (dibaca ulang dari file asli)
            $thumb = (string) $this->manager
                ->decodePath($src)
                ->scaleDown(width: 320)
                ->encodeUsingFormat(Format::JPEG, quality: 70);

            Storage::disk('public')->put("$dir/$name", $main);
            Storage::disk('public')->put("$dir/thumb_$name", $thumb);

            $report->images()->create([
                'path'       => "$dir/$name",
                'thumb_path' => "$dir/thumb_$name",
                'size_bytes' => strlen($main),
            ]);
        }
    }
}