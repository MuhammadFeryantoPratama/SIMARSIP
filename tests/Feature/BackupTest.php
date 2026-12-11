<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DataArsip;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

uses(RefreshDatabase::class);

function backupAdministrator(): User
{
    return User::factory()->create(['role_id' => Role::create(['name' => 'Admin'])->id]);
}

it('restores a downloaded encrypted backup including documents and account data', function (): void {
    Storage::fake('local');
    $admin = backupAdministrator();
    $category = Category::create(['name' => 'Surat']);
    $archive = DataArsip::create(['title' => 'Undangan', 'category_id' => $category->id, 'document_path' => 'archives/surat.pdf']);
    Storage::disk('local')->put($archive->document_path, 'Isi asli');
    $this->actingAs($admin)->get(route('admin.backups.index'))->assertOk()->assertSeeText('Backup Sekarang');
    $this->post(route('admin.backups.store'))->assertSessionHas('success');
    $run = DB::table('backup_runs')->sole();
    $this->get(route('admin.backups.download', $run->id))->assertDownload($run->filename);
    $path = Storage::disk('local')->path('backups/'.$run->filename);
    expect(file_get_contents($path))->not->toContain('Isi asli', $admin->email);
    Storage::disk('local')->delete($archive->document_path);
    $archive->delete();
    $category->delete();
    $this->post(route('admin.backups.restore'), [
        'backup' => new UploadedFile($path, 'backup_terbaru.zip', 'application/zip', null, true),
        'confirmation' => '1',
    ])->assertRedirect(route('login'))->assertSessionHas('success');

    $this->assertGuest();
    $this->assertDatabaseHas('categories', ['name' => 'Surat']);
    expect(Storage::disk('local')->get(DataArsip::sole()->document_path))->toBe('Isi asli');
    $this->assertDatabaseHas('backup_runs', ['type' => 'Restore', 'status' => 'Berhasil']);
});

it('records scheduled backups and rejects a modified document without replacing data', function (): void {
    Storage::fake('local');
    $admin = backupAdministrator();
    Storage::disk('local')->put('archives/a.pdf', 'Original');
    $archive = DataArsip::create(['title' => 'Original', 'document_path' => 'archives/a.pdf']);
    $this->artisan('simarsip:backup')->assertSuccessful();
    $this->assertDatabaseHas('backup_runs', ['type' => 'Otomatis', 'status' => 'Berhasil']);
    $run = DB::table('backup_runs')->sole();
    $zip = new ZipArchive;
    $zip->open(Storage::disk('local')->path('backups/'.$run->filename));
    $manifest = $zip->getFromName('simarsip.enc');
    $zip->close();
    $zip->open(Storage::disk('local')->path('backups/'.$run->filename), ZipArchive::OVERWRITE);
    $zip->addFromString('simarsip.enc', $manifest);
    $zip->addFromString('documents/'.$archive->id, 'Rusak');
    $zip->close();
    $archive->update(['title' => 'Terbaru']);
    $this->actingAs($admin)->post(route('admin.backups.restore'), ['run' => $run->id, 'confirmation' => 1])
        ->assertSessionHas('error');
    expect($archive->fresh()->title)->toBe('Terbaru');
    expect(Storage::disk('local')->get('archives/a.pdf'))->toBe('Original');
    $this->assertDatabaseHas('backup_runs', ['type' => 'Restore', 'status' => 'Gagal']);
});

it('requires confirmation and rejects unrelated files', function (): void {
    Storage::fake('local');
    $this->actingAs(backupAdministrator())->post(route('admin.backups.restore'), [
        'backup' => UploadedFile::fake()->create('dokumen.txt', 1, 'text/plain'),
    ])->assertSessionHasErrors(['backup', 'confirmation']);
    $this->assertDatabaseCount('users', 1);
});

it('denies backup access to non administrators', function (): void {
    $this->actingAs(User::factory()->create())->get(route('admin.backups.index'))->assertForbidden();
    $this->post(route('admin.backups.store'))->assertForbidden();
    $this->post(route('admin.backups.restore'))->assertForbidden();
    $this->get(route('admin.backups.download', 1))->assertForbidden();
});

it('reports a failed backup when a referenced file is missing', function (): void {
    Storage::fake('local');
    DataArsip::create(['document_path' => 'archives/missing.pdf']);
    $this->actingAs(backupAdministrator())->post(route('admin.backups.store'))->assertSessionHas('error');
    $this->assertDatabaseHas('backup_runs', ['status' => 'Gagal']);
    expect(Storage::disk('local')->files('backups'))->toBeEmpty();
});
