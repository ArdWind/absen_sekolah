<?php

namespace Tests\Feature;

use App\Models\MasterUser;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbsensiSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_page_loads(): void
    {
        $this->get('/login')->assertStatus(200)->assertSee('Sistem Absensi Sekolah');
    }

    public function test_admin_can_login_and_view_dashboard_and_auth_config(): void
    {
        $admin = MasterUser::where('nomer_induk', 'admin')->firstOrFail();

        $this->actingAs($admin)->get('/v1/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/v1/dashboard/export-pdf')->assertStatus(200)->assertSee('LAPORAN RINGKASAN');
        $this->actingAs($admin)->get('/v1/admin/auth-config')->assertStatus(200);
        $this->actingAs($admin)->get('/v1/admin/setting-menu')->assertStatus(200);
        $this->actingAs($admin)->get('/v1/admin/role-access')->assertStatus(200);
        $this->actingAs($admin)->get('/v1/master-absensi')->assertStatus(200)->assertSee('Export Report');
        $this->actingAs($admin)->get('/v1/master-absensi/cetak?start_date='.now()->subDay()->toDateString().'&end_date='.now()->toDateString())->assertStatus(200)->assertSee('Export Excel');
        $this->actingAs($admin)->get('/v1/master-mapel')->assertStatus(200);
        $this->actingAs($admin)->get('/v1/master-jadwal')->assertStatus(200);
        $this->actingAs($admin)->get('/v1/ajukan-izin')->assertStatus(200);
        $this->actingAs($admin)->get('/v1/approve-izin')->assertStatus(200);
        $this->actingAs($admin)->get('/v1/admin/audit-trail')->assertStatus(200)->assertSee('PIC');
        $this->actingAs($admin)->get('/v1/admin/audit-trail/export-pdf?start_date='.now()->subDay()->toDateString().'&end_date='.now()->toDateString())->assertStatus(200);
        $this->actingAs($admin)->getJson('/v1/admin/master-user/'.$admin->uid.'/qr-card')->assertStatus(200)->assertJsonStructure(['user', 'qr_svg']);
    }

    public function test_device_role_redirects_to_kiosk_and_can_scan_qr(): void
    {
        $device = MasterUser::where('nomer_induk', 'kiosk01')->firstOrFail();

        $this->actingAs($device)->get('/v1/dashboard')->assertRedirect('/v1/kiosk');
        $this->actingAs($device)->get('/v1/kiosk')->assertStatus(200);

        $this->actingAs($device)
            ->getJson('/api/v1/device/config')
            ->assertStatus(200)
            ->assertJsonStructure(['is_face_active', 'is_qr_active', 'is_finger_active', 'is_emoney_active']);

        \App\Models\MasterAbsensi::where('nomer_induk', '252610002')->delete();

        $this->actingAs($device)
            ->postJson('/api/v1/device/scan-qr', ['id_qr' => 'QR-252610002'])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $murid = MasterUser::where('nomer_induk', '252610002')->firstOrFail();
        \App\Models\AuthConfig::current()->update(['is_emoney_active' => true]);

        $this->actingAs($device)
            ->postJson('/api/v1/device/register-emoney', [
                'user_uid' => $murid->uid,
                'id_emoney' => '04:AA:BB:CC:DD:EE:01',
            ])
            ->assertStatus(200)
            ->assertJsonPath('has_emoney', true)
            ->assertJsonMissingPath('id_emoney');

        $this->actingAs($device)
            ->postJson('/api/v1/device/test-scan', [
                'type' => 'emoney',
                'id_emoney' => '04:aa:bb:cc:dd:ee:01',
            ])
            ->assertStatus(200)
            ->assertJsonPath('matched', true);

        \App\Models\MasterAbsensi::where('nomer_induk', '252610002')->delete();

        $this->actingAs($device)
            ->postJson('/api/v1/device/scan-emoney', [
                'id_emoney' => '04:AA:BB:CC:DD:EE:01',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');
    }

    public function test_murid_cannot_access_auth_config(): void
    {
        $murid = MasterUser::where('nomer_induk', '252610002')->firstOrFail();

        $this->actingAs($murid)->get('/v1/dashboard')->assertStatus(200);
        $this->actingAs($murid)->get('/v1/admin/auth-config')->assertStatus(403)->assertSee('Anda tidak mempunyai akses ke halaman ini.');
        $this->actingAs($murid)->get('/v1/admin/setting-menu')->assertStatus(403)->assertSee('Anda tidak mempunyai akses ke halaman ini.');
    }

    public function test_maintenance_mode_blocks_non_admin_only(): void
    {
        \App\Models\AuthConfig::current()->update(['is_maintenance' => true]);

        $admin = MasterUser::where('nomer_induk', 'admin')->firstOrFail();
        $murid = MasterUser::where('nomer_induk', '252610002')->firstOrFail();

        $this->actingAs($admin)->get('/v1/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/v1/dashboard/export-pdf')->assertStatus(200)->assertSee('LAPORAN RINGKASAN');
        $this->actingAs($murid)->get('/v1/dashboard')->assertStatus(503)->assertSee('MODE MAINTENANCE');
    }
}
