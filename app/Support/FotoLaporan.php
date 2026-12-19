<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class FotoLaporan
{
    /**
     * Simpan foto utama (maks 1600px) dan thumbnail (maks 320px).
     *
     * @return array{0: string, 1: int, 2: string} [path, ukuran foto utama (byte), thumbPath]
     */
    public static function simpan(UploadedFile $file, ?string $folder = null): array
    {
        $asli = @imagecreatefromstring(file_get_contents($file->path()));

        if (! $asli) {
            throw new RuntimeException('Foto tidak bisa dibaca. Coba pilih foto lain.');
        }

        if (in_array($file->extension(), ['jpg', 'jpeg']) && function_exists('exif_read_data')) {
            $arah = @exif_read_data($file->path())['Orientation'] ?? 1;

            $asli = match ($arah) {
                3       => imagerotate($asli, 180, 0) ?: $asli,
                6       => imagerotate($asli, -90, 0) ?: $asli,
                8       => imagerotate($asli, 90, 0) ?: $asli,
                default => $asli,
            };
        }

        $utama = self::jpeg($asli, 1600, 85);
        $thumb = self::jpeg($asli, 320, 70);

        $folder = $folder ?? 'laporan/'.now()->format('Y/m');
        $path   = $folder.'/'.Str::uuid().'.jpg';
        $thumbPath = self::thumbDari($path);

        $disk = Storage::disk('public');
        $disk->put($path, $utama);
        $disk->put($thumbPath, $thumb);

        return [$path, strlen($utama), $thumbPath];
    }

    /**
     * Path thumbnail dari path foto utama (konvensi nama).
     * laporan/2026/12/abc.jpg -> laporan/2026/12/thumb_abc.jpg
     */
    public static function thumbDari(string $path): string
    {
        return dirname($path).'/thumb_'.basename($path);
    }

    /**
     * Pindahkan foto ke subfolder "delete" di folder bulannya.
     * laporan/2026/11/abc.jpg -> laporan/2026/11/delete/abc.jpg
     * (thumbnail tetap di tempatnya)
     */
    public static function pindahKeDihapus(string $path): string
    {
        // sudah di folder delete, jangan dipindah lagi
        if (str_contains($path, '/delete/')) {
            return $path;
        }

        return self::pindah($path, dirname($path).'/delete/'.basename($path));
    }

    public static function pindah(string $dari, string $ke): string
    {
        $disk = Storage::disk('public');

        if ($dari === $ke || ! $disk->exists($dari)) {
            return $dari;
        }

        $disk->makeDirectory(dirname($ke));
        $disk->move($dari, $ke);

        return $ke;
    }

    /**
     * Hapus foto utama beserta thumbnail-nya.
     */
    public static function hapus(string $path): void
    {
        Storage::disk('public')->delete([$path, self::thumbDari($path)]);
    }

    /**
     * Perkecil gambar GD sampai sisi terpanjangnya <= $sisiMaks, lalu encode ke JPEG.
     */
    private static function jpeg(GdImage $sumber, int $sisiMaks, int $kualitas): string
    {
        $lebar  = imagesx($sumber);
        $tinggi = imagesy($sumber);
        $skala  = min(1, $sisiMaks / max($lebar, $tinggi));

        $lebarBaru  = max(1, (int) round($lebar * $skala));
        $tinggiBaru = max(1, (int) round($tinggi * $skala));

        $baru = imagecreatetruecolor($lebarBaru, $tinggiBaru);
        imagefill($baru, 0, 0, imagecolorallocate($baru, 255, 255, 255));
        imagecopyresampled($baru, $sumber, 0, 0, 0, 0, $lebarBaru, $tinggiBaru, $lebar, $tinggi);

        ob_start();
        imagejpeg($baru, null, $kualitas);

        return ob_get_clean();
    }
}