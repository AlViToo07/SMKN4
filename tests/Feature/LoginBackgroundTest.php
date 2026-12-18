<?php

namespace Tests\Feature;

use App\Models\LoginBackground;
use App\Models\User;
use App\Services\RoleSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LoginBackgroundTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_update_delete_login_backgrounds_and_other_roles_are_forbidden(): void
    {
        Storage::fake('public');
        app(RoleSyncService::class)->ensureRolesExist();

        $admin = User::factory()->create(['name' => 'Admin Sekolah']);
        $admin->assignRole(RoleSyncService::ROLE_ADMIN);

        $waka = User::factory()->create(['name' => 'Waka']);
        $waka->assignRole(RoleSyncService::ROLE_WAKA_KURIKULUM);

        $kepsek = User::factory()->create(['name' => 'Kepsek']);
        $kepsek->assignRole(RoleSyncService::ROLE_KEPSEK);

        $guru = User::factory()->create(['name' => 'Guru']);
        $guru->assignRole(RoleSyncService::ROLE_GURU);

        // Non-admin ditolak (403) dan tidak melihat menu
        foreach ([$waka, $kepsek, $guru] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get('/admin/login-backgrounds')->assertForbidden();
            $this->actingAs($nonAdmin)->get('/dashboard')->assertOk()->assertDontSee('Background Login');
        }

        $this->actingAs($admin)->get('/admin/login-backgrounds')->assertOk()->assertSee('Kelola Foto Background Halaman Login');

        // Unggah 2 foto sekaligus
        $file1 = UploadedFile::fake()->image('kampus1.jpg', 1280, 720);
        $file2 = UploadedFile::fake()->image('bengkel2.png', 1280, 720);

        $this->actingAs($admin)->post('/admin/login-backgrounds', [
            'title' => 'Suasana SMKN 4',
            'photos' => [$file1, $file2],
            'is_active' => '1',
        ])->assertRedirect();

        $items = LoginBackground::query()->orderBy('sort_order')->get();
        $this->assertCount(2, $items);
        $this->assertSame('Suasana SMKN 4 (1)', $items[0]->title);
        $this->assertSame('Suasana SMKN 4 (2)', $items[1]->title);
        Storage::disk('public')->assertExists($items[0]->image_path);
        Storage::disk('public')->assertExists($items[1]->image_path);

        // Halaman login (guest) menampilkan carousel 3 detik untuk seluruh foto aktif
        auth()->logout();
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-login-carousel', false)
            ->assertSee('data-interval="3000"', false)
            ->assertSee('Suasana SMKN 4 (1)')
            ->assertSee('data-carousel-slide="0"', false)
            ->assertSee('data-carousel-slide="1"', false);

        // Nonaktifkan foto ke-2 -> hanya 1 foto aktif tersisa pada carousel login
        $this->actingAs($admin)->put("/admin/login-backgrounds/{$items[1]->id}", [
            'title' => 'Bengkel Mesin (Disembunyikan)',
            'sort_order' => 5,
            'is_active' => '0',
        ])->assertRedirect();

        $this->assertFalse($items[1]->fresh()->is_active);
        auth()->logout();
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-carousel-slide="0"', false)
            ->assertDontSee('data-carousel-slide="1"', false);

        // Hapus foto -> berkas terhapus dari storage
        $pathToDelete = $items[0]->image_path;
        $this->actingAs($admin)->delete("/admin/login-backgrounds/{$items[0]->id}")->assertRedirect();
        $this->assertDatabaseMissing('login_backgrounds', ['id' => $items[0]->id]);
        Storage::disk('public')->assertMissing($pathToDelete);
    }
}
