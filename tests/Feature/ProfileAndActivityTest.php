<?php

namespace Tests\Feature;

use App\Models\ArchiveActivity;
use App\Models\Category;
use App\Models\DataArsip;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('requires authentication for account pages', function (string $route): void {
    $this->get(route($route))->assertRedirect(route('login'));
})->with(['profile.edit', 'activities.index']);

it('shows the signed-in profile and hides history from operational roles', function (string $role): void {
    $user = User::factory()->create([
        'role_id' => Role::create(['name' => $role, 'description' => $role])->id,
        'name' => '<b>Budi</b>',
    ]);

    $this->actingAs($user)->get(route('profile.edit'))->assertOk()
        ->assertSeeText($user->name)->assertDontSee($user->name, false)
        ->assertSeeText($user->username)->assertSee($user->email)->assertSeeText($role)
        ->assertDontSee(route('activities.index'));

    $this->get(route('activities.index'))->assertForbidden();
})->with(['Staff', 'Pimpinan']);

it('updates only personal fields and resets verification when email changes', function (): void {
    $user = User::factory()->create();
    $admin = Role::create(['name' => 'Admin', 'description' => 'Admin']);

    $this->actingAs($user)->patch(route('profile.update'), [
        'name' => 'Budi Santoso', 'email' => 'budi@example.org',
        'role_id' => $admin->id, 'username' => 'pengganti',
    ])->assertRedirect(route('profile.edit'))->assertSessionHas('success', 'Profil berhasil diperbarui.');

    $this->assertDatabaseHas('users', [
        'id' => $user->id, 'name' => 'Budi Santoso', 'email' => 'budi@example.org',
        'role_id' => $user->getRawOriginal('role_id'), 'email_verified_at' => null,
    ]);
    expect($user->fresh()->username)->not->toBe('pengganti');
    expect($user->fresh()->role->name)->toBe('Staff');
});

it('allows a name change with the same verified email', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('profile.update'), [
        'name' => 'Budi Santoso', 'email' => $user->email,
    ])->assertSessionHasNoErrors();

    expect($user->fresh())->name->toBe('Budi Santoso')->email_verified_at->not->toBeNull();
});

it('preserves the old profile when the email is invalid or taken', function (string $email, string $message): void {
    $user = User::factory()->create();
    $original = $user->only('name', 'email');
    if ($email === 'taken@example.org') {
        User::factory()->create(['email' => $email]);
    }

    $this->actingAs($user)->patch(route('profile.update'), [
        'name' => 'Perubahan', 'email' => $email,
    ])->assertSessionHasErrors(['email' => $message]);

    expect($user->fresh()->only('name', 'email'))->toBe($original);
})->with([
    ['budi.mail', 'Format email tidak valid.'],
    ['taken@example.org', 'Email sudah digunakan oleh akun lain.'],
]);

it('shows an empty history and filters both inclusive date boundaries', function (string $role): void {
    $user = User::factory()->create(['role_id' => Role::create(['name' => $role, 'description' => $role])->id]);
    $this->actingAs($user)->get(route('activities.index'))->assertOk()
        ->assertSeeText('Riwayat aktivitas belum tersedia.');

    foreach (['2026-10-31 23:59:59', '2026-11-01 00:00:00', '2026-11-21 23:59:59', '2026-11-22 00:00:00'] as $index => $date) {
        ArchiveActivity::factory()->create(['created_at' => $date, 'archive_name' => "Surat-$index.pdf"]);
    }

    $this->get(route('activities.index', ['start' => '2026-11-01', 'end' => '2026-11-21']))
        ->assertOk()->assertSeeInOrder(['Surat-2.pdf', 'Surat-1.pdf'])
        ->assertDontSee('Surat-0.pdf')->assertDontSee('Surat-3.pdf');

    $this->get(route('activities.index', ['start' => '2026-11-22', 'end' => '2026-11-01']))
        ->assertSessionHasErrors('end');
    $this->get(route('activities.index', ['start' => '2026-11-23']))
        ->assertSeeText('Tidak ada aktivitas pada periode ini.');
    $this->get(route(strtolower($role).'.dashboard'))->assertOk()->assertSee(route('activities.index'));
})->with(['Admin', 'Auditor']);

it('keeps the actor and archive details after upload, edit, download and deletion', function (): void {
    Storage::fake('local');
    $staff = User::factory()->create();
    $category = Category::create(['name' => 'Legal']);
    $auditor = User::factory()->create(['role_id' => Role::create(['name' => 'Auditor', 'description' => 'Audit'])->id]);

    $this->actingAs($staff)->post(route('staff.archives.upload'), [
        'document' => UploadedFile::fake()->create('Awal.pdf', 10, 'application/pdf'),
        'category_id' => $category->id,
    ])->assertSessionHasNoErrors();
    $archive = DataArsip::sole();
    $this->patch(route('archives.update', $archive), [
        'title' => 'Revisi.pdf', 'category_id' => $category->id,
    ])->assertSessionHasNoErrors();
    $this->actingAs($auditor)->get(route('archives.download', $archive))->assertDownload();
    $this->delete(route('archives.destroy', $archive))->assertForbidden();
    $this->actingAs($staff)->delete(route('archives.destroy', $archive))->assertRedirect();

    $this->assertModelMissing($archive);
    $this->assertDatabaseCount('archive_activities', 4);
    $this->assertDatabaseHas('archive_activities', [
        'action' => 'Download arsip', 'user_id' => $auditor->id, 'archive_id' => $archive->id,
    ]);
    $this->actingAs($auditor)->get(route('activities.index'))->assertOk()
        ->assertSeeText($staff->username)
        ->assertSeeInOrder(['Hapus arsip', 'Revisi.pdf', 'Download arsip', 'Edit arsip', 'Tambah arsip', 'Awal.pdf']);
});

it('does not record a missing download', function (): void {
    Storage::fake('local');
    $archive = DataArsip::create(['document_path' => 'archives/missing.pdf']);

    $this->actingAs(User::factory()->create())->get(route('archives.download', $archive))->assertNotFound();
    $this->assertDatabaseCount('archive_activities', 0);
});
