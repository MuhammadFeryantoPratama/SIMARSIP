<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

class ArchiveBackup
{
    private const TABLES = ['roles', 'categories', 'users', 'hak_akses', 'data_arsips', 'archive_activities'];

    public function run(string $type, ?string $source = null): string
    {
        return Cache::lock('simarsip-backup', 3600)->block(2, function () use ($type, $source): string {
            $id = DB::table('backup_runs')->insertGetId([
                'type' => $type, 'status' => 'Diproses', 'created_at' => now(),
            ]);
            try {
                $filename = null;
                if ($source === null) {
                    $filename = $this->create();
                } else {
                    $this->restore($source);
                }
                DB::table('backup_runs')->where('id', $id)->update(['status' => 'Berhasil', 'filename' => $filename]);

                return $filename ?? '';
            } catch (Throwable $exception) {
                DB::table('backup_runs')->where('id', $id)->update(['status' => 'Gagal']);
                throw $exception;
            }
        });
    }

    private function create(): string
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('backups');
        $name = 'backup_'.now('Asia/Jakarta')->format('Ymd_His').'_'.Str::random(10).'.zip';
        $path = $disk->path('backups/'.$name);
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Lokasi backup tidak dapat ditulis.');
        }

        try {
            $tables = DB::transaction(function (): array {
                $rows = [];
                foreach (self::TABLES as $table) {
                    $rows[$table] = DB::table($table)->orderBy('id')->get()->all();
                }

                return $rows;
            });
            $hashes = [];
            foreach ($tables['data_arsips'] as $archive) {
                if (! $archive->document_path) {
                    continue;
                }
                $this->validatePath($archive->document_path);
                $file = $disk->path($archive->document_path);
                $entry = 'documents/'.$archive->id;
                if (! is_file($file) || ! $zip->addFile($file, $entry)
                    || ! $zip->setEncryptionName($entry, ZipArchive::EM_AES_256, $this->password())) {
                    throw new RuntimeException('Dokumen arsip tidak dapat dicadangkan.');
                }
                $hashes[$entry] = hash_file('sha256', $file);
            }

            $manifest = Crypt::encryptString(json_encode(['version' => 1, 'tables' => $tables, 'hashes' => $hashes], JSON_THROW_ON_ERROR));
            if (! $zip->addFromString('simarsip.enc', $manifest) || ! $zip->close()) {
                throw new RuntimeException('Backup tidak dapat disimpan.');
            }

            return $name;
        } catch (Throwable $exception) {
            unset($zip);
            $disk->delete('backups/'.$name);
            throw $exception;
        }
    }

    private function restore(string $source): void
    {
        $zip = new ZipArchive;
        if ($zip->open($source, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('ZIP tidak valid.');
        }

        $disk = Storage::disk('local');
        $written = [];
        try {
            $zip->setPassword($this->password());
            $info = $zip->statName('simarsip.enc');
            if (! $info || $info['size'] > 64 * 1024 * 1024) {
                throw new RuntimeException('Manifest tidak valid.');
            }
            $data = json_decode(Crypt::decryptString($zip->getFromName('simarsip.enc')), true, flags: JSON_THROW_ON_ERROR);
            $tables = $data['tables'];
            if ($data['version'] !== 1 || array_keys($tables) !== self::TABLES || $zip->numFiles !== count($data['hashes']) + 1) {
                throw new RuntimeException('Struktur backup tidak sesuai.');
            }

            foreach ($tables['data_arsips'] as $key => $archive) {
                $path = $archive['document_path'];
                if (! $path) {
                    continue;
                }
                $this->validatePath($path);
                $entry = 'documents/'.$archive['id'];
                $stream = $zip->getStream($entry);
                if (! $stream) {
                    throw new RuntimeException('Dokumen backup tidak lengkap.');
                }
                if ($disk->exists($path)) {
                    $path = 'archives/'.Str::uuid().'.'.pathinfo($path, PATHINFO_EXTENSION);
                }
                $written[] = $path;
                try {
                    if (! $disk->put($path, $stream) || ! hash_equals($data['hashes'][$entry], hash_file('sha256', $disk->path($path)))) {
                        throw new RuntimeException('Isi dokumen tidak sesuai.');
                    }
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
                $tables['data_arsips'][$key]['document_path'] = $path;
            }

            DB::transaction(function () use ($tables): void {
                foreach (array_reverse(self::TABLES) as $table) {
                    DB::table($table)->delete();
                }
                foreach (self::TABLES as $table) {
                    foreach (array_chunk($tables[$table], 100) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }
                DB::table('password_reset_tokens')->delete();
                DB::table('sessions')->delete();
            });
        } catch (Throwable $exception) {
            $disk->delete($written);
            throw $exception;
        } finally {
            $zip->close();
        }
    }

    private function validatePath(string $path): void
    {
        if (! preg_match('~^archives/[a-zA-Z0-9_.-]+$~D', $path) || str_contains($path, '..')) {
            throw new RuntimeException('Lokasi dokumen tidak valid.');
        }
    }

    private function password(): string
    {
        return hash_hmac('sha256', 'simarsip-documents', config('app.key'));
    }
}
