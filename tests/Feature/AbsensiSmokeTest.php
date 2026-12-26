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
        $this->get('/login')->assertStatus(200)->assertSee('Sistem Presensi Kiosk');
    }

    public function test_admin_can_login_and_view_dashboard_and_auth_config(): void
    {
        $admin = MasterUser::where('nomer_induk', 'admin')->firstOrFail();

        $this->actingAs($admin)->get('/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/auth-config')->assertStatus(200);
        $this->actingAs($admin)->get('/role-access')->assertStatus(200);
        $this->actingAs($admin)->get('/master-mapel')->assertStatus(200);
        $this->actingAs($admin)->get('/ajukan-izin')->assertStatus(200);
        $this->actingAs($admin)->get('/approve-izin')->assertStatus(200);
        $this->actingAs($admin)->getJson('/master-user/'.$admin->uid.'/qr-card')->assertStatus(200)->assertJsonStructure(['user', 'qr_svg']);
    }

    public function test_device_role_redirects_to_kiosk_and_can_scan_qr(): void
    {
        $device = MasterUser::where('nomer_induk', 'kiosk01')->firstOrFail();

        $this->actingAs($device)->get('/dashboard')->assertRedirect('/kiosk');
        $this->actingAs($device)->get('/kiosk')->assertStatus(200);

        $this->actingAs($device)
            ->getJson('/api/v1/device/config')
            ->assertStatus(200)
            ->assertJsonStructure(['is_face_active', 'is_qr_active', 'is_finger_active']);

        $this->actingAs($device)
            ->postJson('/api/v1/device/scan-qr', ['id_qr' => 'QR-252610002'])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');
    }

    public function test_murid_cannot_access_auth_config(): void
    {
        $murid = MasterUser::where('nomer_induk', '252610002')->firstOrFail();

        $this->actingAs($murid)->get('/dashboard')->assertStatus(200);
        $this->actingAs($murid)->get('/auth-config')->assertStatus(403);
    }

    public function test_maintenance_mode_blocks_non_admin_only(): void
    {
        \App\Models\AuthConfig::current()->update(['is_maintenance' => true]);

        $admin = MasterUser::where('nomer_induk', 'admin')->firstOrFail();
        $murid = MasterUser::where('nomer_induk', '252610002')->firstOrFail();

        $this->actingAs($admin)->get('/dashboard')->assertStatus(200);
        $this->actingAs($murid)->get('/dashboard')->assertStatus(503)->assertSee('MODE MAINTENANCE');
    }
}
