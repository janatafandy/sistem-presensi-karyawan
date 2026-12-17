<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use App\Notifications\LeaveApprovedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_forces_user_role_and_removes_admin_choice(): void
    {
        Storage::fake('local');

        $response = $this->post(route('register'), [
            'name' => 'Pegawai Baru',
            'age' => 28,
            'division' => 'Operasional',
            'email' => 'pegawai@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'profile_photo' => UploadedFile::fake()->image('profile.jpg'),
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertDatabaseHas('users', [
            'email' => 'pegawai@example.com',
            'age' => 28,
            'division' => 'Operasional',
            'role' => 'karyawan',
        ]);

        $user = User::where('email', 'pegawai@example.com')->firstOrFail();
        $this->assertNotNull($user->profile_photo_path);
        $this->assertArrayNotHasKey('profile_photo_path', $user->toArray());
        Storage::disk('local')->assertExists($user->profile_photo_path);
    }

    public function test_registration_requires_age_and_division(): void
    {
        $this->from(route('register'))->post(route('register'), [
            'name' => 'Profil Belum Lengkap',
            'email' => 'profil@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('register'))->assertSessionHasErrors(['age', 'division']);

        $this->assertDatabaseMissing('users', ['email' => 'profil@example.com']);
    }

    public function test_registration_does_not_require_a_face_photo(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Tanpa Foto Profil',
            'age' => 28,
            'division' => 'Operasional',
            'email' => 'tanpa-profil@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertDatabaseHas('users', ['email' => 'tanpa-profil@example.com']);
        $this->assertNull(User::where('email', 'tanpa-profil@example.com')->firstOrFail()->profile_photo_path);
    }

    public function test_employee_can_replace_a_private_profile_photo_and_see_it_after_scanning_qr(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['name' => 'Pegawai Foto', 'role' => 'karyawan']);

        $this->actingAs($user)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Profil saya')
            ->assertSee('Pilih foto profil');

        $this->post(route('profile.photo.update'), [
            'profile_photo' => UploadedFile::fake()->image('profile-first.jpg'),
        ])->assertRedirect(route('profile.show'));

        $firstPath = $user->fresh()->profile_photo_path;
        Storage::disk('local')->assertExists($firstPath);
        $this->get(route('profile.photo'))
            ->assertOk()
            ->assertHeader('cache-control', 'no-store, private');

        $this->post(route('profile.photo.update'), [
            'profile_photo' => UploadedFile::fake()->image('profile-second.jpg'),
        ])->assertRedirect(route('profile.show'));

        $profilePath = $user->fresh()->profile_photo_path;
        $this->assertNotSame($firstPath, $profilePath);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($profilePath);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now('Asia/Jakarta')->toDateString(),
            'token' => 'profile-photo-scan-token',
            'status' => 'pending',
        ]);

        $this->get(route('attendance.scan', ['user' => $user->id, 'token' => $attendance->token]))
            ->assertOk()
            ->assertSee(route('profile.photo'), false)
            ->assertSee('Foto profil Pegawai Foto', false)
            ->assertSee('Pegawai Foto');
    }

    public function test_non_admin_cannot_generate_qr(): void
    {
        $user = User::factory()->create([
            'email' => 'karyawan3@example.com',
            'role' => 'karyawan',
        ]);

        $response = $this->actingAs($user)->get(route('qr.generate', $user->id));

        $response->assertForbidden();
    }

    public function test_employee_dashboard_is_available_and_has_scan_action(): void
    {
        $user = User::factory()->create([
            'role' => 'karyawan',
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Ruang kerja pribadi');
        $response->assertSee(route('scan.camera'), false);
        $response->assertSee('dashboard-scan-link');
        $response->assertSee(route('attendance.area.check'), false);
        $response->assertSee('Anda di luar area kantor.');
        $response->assertSee('user-shell');
        $response->assertSee('dashboard-user');
    }

    public function test_login_page_shows_the_refreshed_workspace_design(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertHeader('Cache-Control', 'no-store, private');
        $response->assertSee('Ruang untuk');
        $response->assertSee('Selamat datang');
        $response->assertSee('Ritme tim');
        $response->assertSee('Masuk ke ruang kerja');
        $response->assertSee('css/signature-ui.css');
    }

    public function test_successful_login_opens_the_dashboard_with_an_authenticated_session(): void
    {
        $user = User::factory()->create([
            'email' => 'login-flow@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_first_login_does_not_require_face_enrollment(): void
    {
        $user = User::factory()->create([
            'email' => 'first-login@example.com',
            'password' => Hash::make('password123'),
        ]);
        $user->forceFill(['face_template' => null, 'face_enrolled_at' => null])->save();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertOk();
        $this->get('/face/enroll')->assertNotFound();
    }

    public function test_admin_without_face_template_can_log_in_and_use_dashboard_without_face_enrollment(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-without-face@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);
        $admin->forceFill(['face_template' => null, 'face_enrolled_at' => null])->save();

        $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($admin);
        $this->get(route('dashboard'))->assertOk();
        $this->get('/face/enroll')->assertNotFound();
        $this->assertNull($admin->fresh()->face_template);
    }

    public function test_attendance_no_longer_accepts_a_selfie_upload(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/attendance/selfie', [
            'photo' => UploadedFile::fake()->image('selfie.jpg'),
        ])->assertNotFound();
    }

    public function test_expired_login_session_redirects_back_to_a_fresh_login_form(): void
    {
        $request = Request::create('/login', 'POST');
        $request->setRouteResolver(fn () => app('router')->getRoutes()->getByName('login'));

        $response = app(\App\Exceptions\Handler::class)->render($request, new TokenMismatchException);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('login'), $response->headers->get('Location'));
        $this->assertSame('Sesi Anda sudah berakhir. Silakan coba kembali.', Session::get('status'));
    }

    public function test_opening_login_does_not_reset_the_admin_password(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@equityworld.com']);
        $admin->forceFill([
            'name' => 'Admin Equityworld',
            'role' => 'admin',
            'password' => Hash::make('password-admin-baru'),
        ])->save();

        $this->get(route('login'))->assertOk();

        $this->assertTrue(Hash::check('password-admin-baru', $admin->fresh()->password));
    }

    public function test_register_page_is_not_cached(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
        $response->assertHeader('Cache-Control', 'no-store, private');
        $response->assertSee('name="age"', false);
        $response->assertSee('name="division"', false);
    }

    public function test_removed_account_and_background_job_features_are_not_available(): void
    {
        foreach (['password_reset_tokens', 'personal_access_tokens', 'failed_jobs', 'jobs', 'recap_exports'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "The {$table} table should not exist.");
        }

        $this->get('/forgot-password')->assertNotFound();
        $this->get('/tokens')->assertNotFound();
        $this->get('/admin/failed-jobs')->assertNotFound();
        $this->get('/api/user')->assertNotFound();
    }

    public function test_admin_recap_uses_corporate_layout_and_shows_attendance_summary(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['name' => 'Pegawai Rekap']);

        foreach ([
            ['hadir', '08:00:00', '17:00:00', null],
            ['telat', '08:20:00', null, null],
            ['izin', null, null, 'Ada keperluan keluarga'],
            ['sakit', null, null, 'Demam'],
            ['cuti', null, null, 'Cuti tahunan'],
            ['pending', null, null, null],
        ] as $index => [$status, $checkIn, $checkOut, $reason]) {
            Attendance::create([
                'user_id' => $employee->id,
                'date' => now()->subDays($index)->toDateString(),
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'reason' => $reason,
                'token' => 'recap-layout-token-'.$index,
                'status' => $status,
            ]);
        }

        $response = $this->actingAs($admin)->get(route('rekap'));

        $response->assertOk();
        $response->assertSee('corporate-recap-page');
        $response->assertSee('corporate-metric-grid');
        $response->assertSee('Pegawai Rekap');
        $response->assertSee('Total riwayat presensi');
        $response->assertSee('Total kehadiran');
        $response->assertSee('Check-out tercatat');
        $response->assertSee('Sakit');
        $response->assertSee('Cuti');
        $response->assertSee('Terlambat');
        $response->assertSee('Unduh PDF');
        $response->assertSee(route('rekap.pdf'), false);
        $response->assertSee('target="_self"', false);
        $response->assertSee('css/signature-ui.css');
    }

    public function test_admin_can_download_recap_pdf(): void
    {
        $admin = User::factory()->create(['name' => 'Admin PDF', 'role' => 'admin']);
        $employee = User::factory()->create(['name' => 'Karyawan PDF', 'role' => 'karyawan']);
        $otherEmployee = User::factory()->create(['name' => 'Karyawan Rahasia', 'role' => 'karyawan']);

        foreach ([$employee, $otherEmployee] as $index => $user) {
            Attendance::create([
                'user_id' => $user->id,
                'date' => now()->subDays($index)->toDateString(),
                'check_in' => '08:00:00',
                'token' => 'employee-pdf-'.$index,
                'status' => 'hadir',
            ]);
        }

        $response = $this->actingAs($admin)->get(route('rekap.pdf'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertHeader('content-disposition');
        $this->assertStringContainsString('filename=rekap-presensi-', $response->headers->get('content-disposition'));
        $this->assertStringEndsWith('.pdf', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertMatchesRegularExpression('/\/Type\s*\/Pages\b[^>]*\/Count\s+1/s', $response->getContent());
    }

    public function test_employee_cannot_download_recap_pdf(): void
    {
        $employee = User::factory()->create(['role' => 'karyawan']);

        $this->actingAs($employee)->get(route('rekap.pdf'))->assertForbidden();
    }

    public function test_recap_pdf_paginates_when_attendance_records_span_multiple_pages(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Banyak', 'role' => 'admin']);
        $employee = User::factory()->create(['name' => 'Karyawan Banyak', 'role' => 'karyawan']);

        for ($index = 0; $index < 60; $index++) {
            Attendance::create([
                'user_id' => $employee->id,
                'date' => now()->subDays($index)->toDateString(),
                'check_in' => '08:00:00',
                'token' => 'paginated-pdf-'.$index,
                'status' => 'hadir',
            ]);
        }

        $response = $this->actingAs($admin)->get(route('rekap.pdf'));

        $response->assertOk();
        $this->assertMatchesRegularExpression('/\/Type\s*\/Pages\b[^>]*\/Count\s+[2-9]/s', $response->getContent());
    }

    public function test_recap_pdf_view_has_company_letterhead_and_management_signature(): void
    {
        $user = User::factory()->create(['name' => 'Karyawan PDF', 'role' => 'karyawan']);
        $generatedAt = now('Asia/Jakarta')->setDate(2026, 11, 30);

        $html = view('rekap-pdf', [
            'attendances' => collect(),
            'user' => $user,
            'generatedAt' => $generatedAt,
        ])->render();

        $this->assertStringContainsString(public_path('images/equityworld-logo.png'), $html);
        $this->assertStringContainsString('PT Equityworld Futures', $html);
        $this->assertStringContainsString('Sahid Sudirman Center Lt. 9 Unit C, D, G, H', $html);
        $this->assertStringContainsString('Jl. Jend. Sudirman No. 86', $html);
        $this->assertStringContainsString('Jakarta, Senin, 30 November 2026', $html);
        $this->assertStringContainsString('Dalam Sepengetahuan', $html);
        $this->assertStringContainsString('Management Office (MO)', $html);
        $this->assertStringContainsString('(Wulan andi, S. I. Kom)', $html);
        $this->assertStringContainsString('display: inline-block;', $html);
        $this->assertStringContainsString('border-bottom: 1px solid #334155;', $html);
        $this->assertStringNotContainsString('Human Resources (HR)', $html);
        $this->assertStringNotContainsString('<div class="signature-role">HR</div>', $html);
        $this->assertStringContainsString('text-align: center;', $html);
    }

    public function test_admin_employee_directory_and_forms_use_corporate_layout(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['name' => 'Pegawai Direktori', 'email' => 'direktori@example.com']);

        $directory = $this->actingAs($admin)->get(route('employees.index'));
        $directory->assertOk();
        $directory->assertSee('corporate-employees-page');
        $directory->assertSee('Pegawai Direktori');
        $directory->assertSee(route('employees.create'), false);

        $create = $this->get(route('employees.create'));
        $create->assertOk();
        $create->assertSee('corporate-form-layout');
        $create->assertSee('Simpan karyawan');
        $create->assertSee('name="age"', false);
        $create->assertSee('name="division"', false);

        $edit = $this->get(route('employees.edit', $employee->id));
        $edit->assertOk();
        $edit->assertSee('Informasi akun');
        $edit->assertSee('value="Pegawai Direktori"', false);

        $this->post(route('employees.store'), [
            'name' => 'Anggota Baru',
            'age' => 31,
            'division' => 'Keuangan',
            'email' => 'anggota-baru@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('employees.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'anggota-baru@example.com',
            'age' => 31,
            'division' => 'Keuangan',
        ]);

        $this->put(route('employees.update', $employee->id), [
            'name' => 'Pegawai Direktori',
            'age' => 29,
            'division' => 'Teknologi',
            'email' => 'direktori@example.com',
        ])->assertRedirect(route('employees.index'));

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'age' => 29,
            'division' => 'Teknologi',
        ]);
    }

    public function test_attendance_selfie_is_private_and_only_admin_can_view_it(): void
    {
        Storage::fake('local');
        $photoPath = UploadedFile::fake()->image('attendance.jpg')->store('attendance-selfies/1', 'local');
        $employee = User::factory()->create(['role' => 'karyawan']);
        $admin = User::factory()->create(['role' => 'admin']);
        $attendance = Attendance::create([
            'user_id' => $employee->id,
            'date' => now()->toDateString(),
            'check_in' => '08:00:00',
            'token' => 'private-selfie-token',
            'status' => 'hadir',
            'selfie_path' => $photoPath,
        ]);

        $this->actingAs($employee)->get(route('attendance.selfie.show', $attendance->id))
            ->assertOk()
            ->assertHeader('cache-control', 'no-store, private');

        $this->actingAs($admin)->get(route('attendance.selfie.show', $attendance->id))
            ->assertOk()
            ->assertHeader('cache-control', 'no-store, private');

        $this->get(route('rekap'))
            ->assertOk()
            ->assertSee(route('attendance.selfie.show', $attendance->id), false);
    }

    public function test_employee_recap_remains_limited_to_their_own_records(): void
    {
        $employee = User::factory()->create(['name' => 'Karyawan Sendiri', 'role' => 'karyawan']);
        $otherEmployee = User::factory()->create(['name' => 'Karyawan Lain', 'role' => 'karyawan']);

        foreach ([$employee, $otherEmployee] as $index => $user) {
            Attendance::create([
                'user_id' => $user->id,
                'date' => now()->subDays($index)->toDateString(),
                'check_in' => '08:00:00',
                'token' => 'employee-recap-'.$index,
                'status' => 'hadir',
            ]);
        }

        $response = $this->actingAs($employee)->get(route('rekap'));

        $response->assertOk();
        $response->assertSee('Karyawan Sendiri');
        $response->assertDontSee('Karyawan Lain');
        $response->assertDontSee('Unduh PDF');
        $response->assertDontSee(route('rekap.pdf'), false);
    }

    public function test_employee_can_filter_their_recap_by_attendance_status(): void
    {
        $employee = User::factory()->create(['role' => 'karyawan']);
        $otherEmployee = User::factory()->create(['role' => 'karyawan']);
        $statuses = ['hadir', 'telat', 'izin', 'sakit', 'cuti', 'pending'];

        foreach ($statuses as $index => $status) {
            Attendance::create([
                'user_id' => $employee->id,
                'date' => now()->subDays($index)->toDateString(),
                'token' => 'filtered-recap-'.$status,
                'status' => $status,
                'reason' => 'filter-result-'.$status,
            ]);
        }

        Attendance::create([
            'user_id' => $otherEmployee->id,
            'date' => now()->toDateString(),
            'token' => 'other-user-filtered-recap',
            'status' => 'telat',
            'reason' => 'other-user-filter-marker',
        ]);

        foreach ($statuses as $status) {
            $response = $this->actingAs($employee)->get(route('rekap', ['status' => $status]));

            $response->assertOk();
            $response->assertSee('value="'.$status.'" selected', false);
            $response->assertDontSee('other-user-filter-marker');

            foreach (array_diff($statuses, [$status]) as $otherStatus) {
                $response->assertDontSee('filter-result-'.$otherStatus);
            }
        }
    }

    public function test_employee_dashboard_only_shows_their_own_attendance(): void
    {
        $user = User::factory()->create([
            'name' => 'Pegawai Saya',
            'role' => 'karyawan',
        ]);
        $otherUser = User::factory()->create([
            'name' => 'Pegawai Rekan',
            'role' => 'karyawan',
        ]);

        Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'check_in' => '08:00:00',
            'token' => 'own-attendance-token',
            'status' => 'hadir',
        ]);
        Attendance::create([
            'user_id' => $otherUser->id,
            'date' => now()->toDateString(),
            'check_in' => '08:30:00',
            'token' => 'other-attendance-token',
            'status' => 'telat',
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Pegawai Saya');
        $response->assertDontSee('Pegawai Rekan');
        $response->assertSee('100%');
        $response->assertSee('1 hari hadir bulan ini');
        $response->assertSee('0 kali terlambat');
        $response->assertSee('Pulang cepat');
        $response->assertSee('Keterangan terlambat');
        $response->assertSee('Keterangan izin/sakit');
    }

    public function test_admin_dashboard_does_not_count_leave_as_attendance(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'karyawan']);

        Attendance::create([
            'user_id' => $employee->id,
            'date' => now()->toDateString(),
            'check_in' => '08:00:00',
            'check_out' => '08:00:00',
            'token' => 'leave-attendance-token',
            'status' => 'cuti',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('0%');
        $response->assertSee('Cuti');
        $response->assertSee('admin-shell');
        $response->assertSee('dashboard-admin');
        $response->assertSee('css/signature-ui.css');
    }

    public function test_generated_qr_uses_configured_network_url(): void
    {
        config(['app.qr_scan_url' => 'http://presensi.example.test:8001']);

        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'karyawan']);

        $response = $this->actingAs($admin)->get(route('qr.generate', $employee->id));
        $attendance = Attendance::where('user_id', $employee->id)->firstOrFail();

        $response->assertOk();
        $response->assertSee('presensi.example.test:8001');
        $response->assertSee('qr\\/scan\\/'.$employee->id);
        $response->assertSee($attendance->token);
        $response->assertSee('Berlaku 30 detik untuk pemindaian awal');
        $response->assertSee('Sisa waktu pemindaian');
    }

    public function test_camera_scanner_builds_attendance_url_on_the_current_origin(): void
    {
        $employee = User::factory()->create(['role' => 'karyawan']);
        $scanUrlTemplate = route('attendance.scan', [
            'user' => '__USER_ID__',
            'token' => '__TOKEN__',
        ]);

        $response = $this->actingAs($employee)->get(route('scan.camera'));

        $response->assertOk();
        $response->assertSee('data-attendance-scan-url-template="'.$scanUrlTemplate.'"', false);
        $response->assertSee('new URL(String(value).trim())', false);
        $response->assertSee('window.location.href = attendanceUrl', false);
    }

    public function test_approved_leave_allows_scan_attempt_but_keeps_attendance_unavailable(): void
    {
        $employee = User::factory()->create(['role' => 'karyawan']);
        $leaveStart = now('Asia/Jakarta')->toDateString();
        Attendance::create([
            'user_id' => $employee->id,
            'date' => $leaveStart,
            'token' => 'approved-leave-today',
            'status' => 'cuti',
            'leave_start_date' => $leaveStart,
            'leave_end_date' => now('Asia/Jakarta')->addDays(2)->toDateString(),
            'leave_status' => 'approved',
        ]);

        $this->actingAs($employee)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Scan presensi dinonaktifkan')
            ->assertSee('class="dashboard-button dashboard-button-primary dashboard-action-disabled" disabled', false)
            ->assertSee('Anda sedang cuti hari ini.')
            ->assertSee('profile-attendance.css?v=4', false);

        $this->get(route('scan.camera'))
            ->assertOk()
            ->assertSee('id="start-camera-btn" class="btn-upload" ', false)
            ->assertDontSee('Pemindaian dinonaktifkan karena Anda sedang cuti hari ini.')
            ->assertDontSee('class="btn-upload" disabled', false);
    }

    public function test_approved_leave_blocks_qr_attendance_even_when_submitted_directly(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(7, 55, 0));
        $employee = User::factory()->create(['role' => 'karyawan']);
        $today = now('Asia/Jakarta')->toDateString();
        $attendance = Attendance::create([
            'user_id' => $employee->id,
            'date' => $today,
            'token' => 'attendance-during-leave',
            'status' => 'pending',
        ]);
        Attendance::create([
            'user_id' => $employee->id,
            'date' => $today,
            'token' => 'approved-multi-day-leave',
            'status' => 'cuti',
            'leave_start_date' => now('Asia/Jakarta')->subDay()->toDateString(),
            'leave_end_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'leave_status' => 'approved',
        ]);

        $this->actingAs($employee)->get(route('attendance.scan', [
            'user' => $employee->id,
            'token' => $attendance->token,
        ]))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', 'Maaf Status Anda Sedang Cuti');

        $this->post(route('scan.qr'), [
            'token' => $attendance->token,
            'user_id' => $employee->id,
            'status' => 'hadir',
        ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', 'Maaf Status Anda Sedang Cuti');

        $this->assertSame('pending', $attendance->fresh()->status);
        $this->assertNull($attendance->fresh()->check_in);
    }

    public function test_cuti_record_blocks_scan_controls_for_its_full_date_range(): void
    {
        $employee = User::factory()->create(['role' => 'karyawan']);
        Attendance::create([
            'user_id' => $employee->id,
            'date' => now('Asia/Jakarta')->subDay()->toDateString(),
            'token' => 'legacy-cuti-range',
            'status' => 'cuti',
            'leave_start_date' => now('Asia/Jakarta')->subDay()->toDateString(),
            'leave_end_date' => now('Asia/Jakarta')->addDay()->toDateString(),
        ]);

        $this->actingAs($employee)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Scan presensi dinonaktifkan')
            ->assertDontSee('href="'.route('scan.camera').'"', false);

        $this->get(route('scan.camera'))
            ->assertOk()
            ->assertSee('id="start-camera-btn" class="btn-upload" ', false)
            ->assertDontSee('Pemindaian dinonaktifkan karena Anda sedang cuti hari ini.');
    }

    public function test_admin_cannot_generate_qr_for_employee_with_cuti_status_today(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'karyawan']);
        $today = now('Asia/Jakarta')->toDateString();
        Attendance::create([
            'user_id' => $employee->id,
            'date' => $today,
            'token' => 'daily-cuti-qr-block',
            'status' => 'cuti',
        ]);

        $this->actingAs($admin)->get(route('employees.index'))
            ->assertOk()
            ->assertSee('QR tidak tersedia untuk '.$employee->name.' karena sedang cuti', false)
            ->assertSee('class="corporate-icon-action corporate-qr-action" title="Karyawan sedang cuti"', false);

        $this->actingAs($admin)->get(route('qr.generate', $employee->id))
            ->assertRedirect(route('employees.index'))
            ->assertSessionHas('error', 'QR presensi tidak dapat dibuat karena karyawan sedang cuti hari ini.');

        $this->assertDatabaseMissing('attendances', [
            'user_id' => $employee->id,
            'status' => 'pending',
        ]);
    }

    public function test_qr_scanning_and_generation_resume_after_the_leave_end_date(): void
    {
        $today = now('Asia/Jakarta')->toDateString();
        $employee = User::factory()->create(['role' => 'karyawan']);
        $admin = User::factory()->create(['role' => 'admin']);
        Attendance::create([
            'user_id' => $employee->id,
            'date' => now('Asia/Jakarta')->subDays(2)->toDateString(),
            'token' => 'leave-ended-yesterday',
            'status' => 'cuti',
            'leave_start_date' => now('Asia/Jakarta')->subDays(2)->toDateString(),
            'leave_end_date' => now('Asia/Jakarta')->subDay()->toDateString(),
            'leave_status' => 'approved',
        ]);
        $this->travelTo(now('Asia/Jakarta')->addDay()->setTime(8, 0, 0));

        $this->actingAs($employee)->get(route('scan.camera'))
            ->assertOk()
            ->assertSee('id="start-camera-btn" class="btn-upload" >', false)
            ->assertDontSee('Pemindaian dinonaktifkan karena Anda sedang cuti hari ini.');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('scan.camera').'"', false)
            ->assertSee('Scan presensi');

        $this->actingAs($admin)->get(route('employees.index'))
            ->assertOk()
            ->assertSee(route('qr.generate', $employee->id), false)
            ->assertDontSee('QR tidak tersedia untuk '.$employee->name.' karena sedang cuti', false);

        $this->get(route('qr.generate', $employee->id))
            ->assertOk()
            ->assertSee('Berlaku 30 detik untuk pemindaian awal');
    }

    public function test_scan_link_requires_employee_login_and_shows_employee_data(): void
    {
        $employee = User::factory()->create([
            'name' => 'Pegawai Scan',
            'age' => 28,
            'division' => 'Operasional',
            'role' => 'karyawan',
        ]);
        $attendance = Attendance::create([
            'user_id' => $employee->id,
            'date' => now()->toDateString(),
            'token' => 'scan-ui-token',
            'status' => 'pending',
        ]);

        $scanUrl = route('attendance.scan', [
            'user' => $employee->id,
            'token' => $attendance->token,
        ]);

        $this->travelTo(now('Asia/Jakarta')->setTime(9, 0, 0));
        $this->get($scanUrl)->assertRedirect(route('login'));
        $this->verifyAttendanceLocation($employee, $attendance);
        $response = $this->get($scanUrl);

        $response->assertOk();
        $response->assertSee('Pegawai Scan');
        $response->assertSee('28 tahun');
        $response->assertSee('Operasional');
        $response->assertSee('Maaf, Anda terlambat. Mohon isi alasan keterlambatan.');
        $response->assertSee('late-reason', false);
        $response->assertDontSee('option-izin');
        $response->assertDontSee('option-sakit');
        $response->assertSee('scan-profile-placeholder');
    }

    public function test_employee_can_open_the_scan_page_without_face_enrollment_or_profile_photo(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);
        $user->forceFill(['face_template' => null, 'face_enrolled_at' => null])->save();
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'token' => 'no-face-enrollment-token',
            'status' => 'pending',
        ]);

        $this->actingAs($user)->get(route('attendance.scan', [
            'user' => $user->id,
            'token' => $attendance->token,
        ]))->assertOk()->assertSee($user->name);
    }

    public function test_location_inside_500_meters_records_attendance_automatically(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(7, 55, 0));
        $user = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'token' => 'inside-geofence-token',
            'status' => 'pending',
        ]);
        $latitude = (float) config('attendance_geofence.latitude') + rad2deg(499 / 6371000);
        $longitude = (float) config('attendance_geofence.longitude');

        $this->actingAs($user)->post(route('attendance.location.check'), [
            'token' => $attendance->token,
            'user_id' => $user->id,
            'latitude' => $latitude,
            'longitude' => $longitude,
        ])->assertRedirect(route('attendance.scan', ['user' => $user->id, 'token' => $attendance->token]));

        $this->get(route('attendance.scan', ['user' => $user->id, 'token' => $attendance->token]))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', 'Presensi hadir berhasil dicatat.');

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'hadir',
            'check_in' => '07:55:00',
        ]);
    }

    public function test_location_outside_500_meters_redirects_to_dashboard_without_recording_attendance(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'token' => 'outside-geofence-token',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)->post(route('attendance.location.check'), [
            'token' => $attendance->token,
            'user_id' => $user->id,
            'latitude' => (float) config('attendance_geofence.latitude') + rad2deg(501 / 6371000),
            'longitude' => (float) config('attendance_geofence.longitude'),
        ]);

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', 'Anda di luar area kantor. Absensi hanya bisa dilakukan dalam radius 500 meter dari SMK Telekomunikasi Telesandi Bekasi.');

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'pending',
            'check_in' => null,
        ]);
    }

    public function test_office_area_check_rejects_locations_outside_the_radius(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);

        $this->actingAs($user)->postJson(route('attendance.area.check'), [
            'latitude' => (float) config('attendance_geofence.latitude') + rad2deg(501 / 6371000),
            'longitude' => (float) config('attendance_geofence.longitude'),
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Anda di luar area kantor. Scan presensi hanya bisa dilakukan di dalam radius kantor.');

        $this->postJson(route('attendance.area.check'), [
            'latitude' => (float) config('attendance_geofence.latitude'),
            'longitude' => (float) config('attendance_geofence.longitude'),
        ])->assertOk();
    }

    public function test_attendance_post_without_location_verification_is_rejected(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'token' => 'unverified-geofence-token',
            'status' => 'pending',
        ]);

        $this->actingAs($user)->post(route('scan.qr'), [
            'token' => $attendance->token,
            'user_id' => $user->id,
            'status' => 'hadir',
            'late_reason' => 'Alasan keterlambatan untuk pengujian.',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', 'Lokasi presensi belum diverifikasi. Scan ulang QR dan izinkan akses lokasi.');

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'pending',
            'check_in' => null,
        ]);
    }

    public function test_denied_location_permission_redirects_to_dashboard_without_allowing_attendance(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'token' => 'denied-location-token',
            'status' => 'pending',
        ]);

        $this->actingAs($user)->post(route('attendance.location.check'), [
            'token' => $attendance->token,
            'user_id' => $user->id,
            'location_error' => 'permission_denied',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', 'Akses lokasi ditolak. Izinkan lokasi di browser lalu scan ulang QR presensi.');
    }

    public function test_pending_attendance_becomes_alpha_at_seventeen_thirty(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now('Asia/Jakarta')->toDateString(),
            'token' => 'pending-alpha-token',
            'status' => 'pending',
        ]);

        $this->travelTo(now('Asia/Jakarta')->setTime(16, 59, 0));
        $this->actingAs($user)->get(route('rekap'))->assertOk();
        $this->assertSame('pending', $attendance->fresh()->status);

        $this->travelTo(now('Asia/Jakarta')->setTime(17, 30, 0));
        $this->actingAs($user)->get(route('rekap'))
            ->assertOk()
            ->assertSee('Alpha');

        $this->assertSame('alpha', $attendance->fresh()->status);
    }

    public function test_employee_cannot_use_another_employees_attendance_qr(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);
        $otherEmployee = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $otherEmployee->id,
            'date' => now()->toDateString(),
            'token' => 'other-employee-token',
            'status' => 'pending',
        ]);

        $this->actingAs($user)->get(route('attendance.scan', [
            'user' => $otherEmployee->id,
            'token' => $attendance->token,
        ]))->assertForbidden();
    }

    public function test_qr_timer_expiry_does_not_block_attendance_submission(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(7, 55, 0));
        $user = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'token' => 'expiring-scan-token',
            'status' => 'pending',
        ]);

        $this->actingAs($user)->get(route('attendance.scan', [
            'user' => $user->id,
            'token' => $attendance->token,
        ]))->assertOk();

        $this->travel(30)->seconds();

        $this->get(route('attendance.scan', [
            'user' => $user->id,
            'token' => $attendance->token,
        ]))->assertOk();

        $this->verifyAttendanceLocation($user, $attendance);
        $this->post(route('scan.qr'), [
            'token' => $attendance->token,
            'user_id' => $user->id,
            'status' => 'hadir',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', 'Presensi hadir berhasil dicatat.');

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'hadir',
        ]);
    }

    public function test_qr_still_expires_for_new_scan_without_opening_attendance_page(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(7, 55, 0));
        $user = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'token' => 'unopened-expired-scan-token',
            'status' => 'pending',
        ]);

        $this->travel(30)->seconds();

        $this->actingAs($user)->get(route('attendance.scan', [
            'user' => $user->id,
            'token' => $attendance->token,
        ]))->assertGone()
            ->assertSee('QR sudah kedaluwarsa');

        $this->post(route('scan.qr'), [
            'token' => $attendance->token,
            'user_id' => $user->id,
            'status' => 'hadir',
        ])->assertGone()
            ->assertSee('QR sudah kedaluwarsa');

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'pending',
            'check_in' => null,
        ]);
    }

    public function test_admin_can_regenerate_qr_after_attendance_without_duplicate_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $employee->id,
            'date' => now()->toDateString(),
            'check_in' => '08:00:00',
            'check_out' => '17:00:00',
            'token' => 'previous-token',
            'status' => 'hadir',
        ]);

        $response = $this->actingAs($admin)->get(route('qr.generate', $employee->id));

        $response->assertOk();
        $this->assertDatabaseCount('attendances', 1);
        $attendance->refresh();
        $this->assertNotSame('previous-token', $attendance->token);
        $this->assertSame('08:00:00', $attendance->check_in);
        $this->assertSame('17:00:00', $attendance->check_out);
    }

    public function test_admin_dashboard_qr_action_opens_employee_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee(route('employees.index'), false);
    }

    public function test_reissued_qr_for_completed_attendance_shows_confirmation_to_employee(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'check_in' => '08:00:00',
            'check_out' => '17:00:00',
            'token' => 'completed-token',
            'status' => 'hadir',
        ]);

        $response = $this->actingAs($user)->get(route('attendance.scan', [
            'user' => $user->id,
            'token' => $attendance->token,
        ]));

        $response->assertOk();
        $response->assertSee('Presensi sudah tercatat pukul 08:00');
        $response->assertDontSee('option-hadir');
    }

    public function test_scanning_invalid_qr_shows_branded_error_page(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);

        $response = $this->actingAs($user)->get(route('attendance.scan', [
            'user' => $user->id,
            'token' => 'invalid-token',
        ]));

        $response->assertNotFound();
        $response->assertSee('QR tidak berlaku');
        $response->assertSee('Minta admin membuat QR presensi yang baru.');
    }

    public function test_successful_qr_scan_shows_attendance_confirmation(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);
        $this->travelTo(now('Asia/Jakarta')->setTime(7, 55, 0));
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'token' => 'successful-scan-token',
            'status' => 'pending',
        ]);

        $this->verifyAttendanceLocation($user, $attendance);
        $response = $this->post(route('scan.qr'), [
            'token' => $attendance->token,
            'user_id' => $user->id,
            'status' => 'izin',
        ]);

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', 'Presensi hadir berhasil dicatat.');

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'hadir',
            'selfie_path' => null,
        ]);
        $this->assertNotNull($attendance->fresh()->check_in);
    }

    public function test_izin_reason_is_saved_for_absent_status(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'token' => 'token-izin-123',
            'status' => 'pending',
        ]);

        $this->actingAs($user)->post(route('leave.store'), [
            'request_type' => 'izin',
            'absence_date' => now('Asia/Jakarta')->addDays(3)->toDateString(),
            'reason' => 'Keperluan keluarga.',
            'absence_photo' => UploadedFile::fake()->image('izin.jpg'),
        ])->assertRedirect(route('leave.index'))
            ->assertSessionHas('success', 'Izin hari ini berhasil dicatat.');

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'izin',
            'date' => now('Asia/Jakarta')->toDateString(),
            'leave_start_date' => now('Asia/Jakarta')->toDateString(),
            'leave_status' => null,
            'reason' => 'Keperluan keluarga.',
        ]);
        $attendance->refresh();
        $this->assertNotNull($attendance->absence_photo_path);
        Storage::disk('local')->assertExists($attendance->absence_photo_path);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('leave.approve', $attendance))
            ->assertNotFound();
        $this->get(route('leave.admin'))
            ->assertOk()
            ->assertSee('Persetujuan cuti')
            ->assertDontSee('Keperluan keluarga.');

        $this->assertSame('izin', $attendance->fresh()->status);
        $this->assertNull($attendance->fresh()->check_in);
        $this->get(route('attendance.absence-evidence.show', $attendance))
            ->assertOk();
        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('>Izin</strong>', false)
            ->assertSee('Ketidakhadiran sudah tercatat hari ini.');
    }

    public function test_sick_status_requires_a_reason_and_is_saved_separately(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'token' => 'sick-attendance-token',
            'status' => 'pending',
        ]);
        $this->actingAs($user)->post(route('leave.store'), [
            'request_type' => 'sakit',
            'reason' => 'Demam',
            'absence_photo' => UploadedFile::fake()->image('sakit.jpg'),
        ])->assertRedirect(route('leave.index'))
            ->assertSessionHas('success', 'Sakit hari ini berhasil dicatat.');

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'sakit',
            'date' => now('Asia/Jakarta')->toDateString(),
            'leave_start_date' => now('Asia/Jakarta')->toDateString(),
            'reason' => 'Demam',
            'leave_status' => null,
        ]);
        $attendance->refresh();
        $this->assertNotNull($attendance->absence_photo_path);
        Storage::disk('local')->assertExists($attendance->absence_photo_path);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('leave.approve', $attendance))
            ->assertNotFound();
        $this->assertSame('sakit', $attendance->fresh()->status);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ketidakhadiran sudah tercatat hari ini.')
            ->assertSee('>Sakit</strong>', false);
    }

    public function test_izin_and_sakit_require_evidence_photo_and_use_today_without_a_date_picker(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);

        $this->actingAs($user)->get(route('leave.index'))
            ->assertOk()
            ->assertDontSee('Tanggal ketidakhadiran otomatis')
            ->assertDontSee('name="absence_date"', false)
            ->assertSee('name="absence_photo"', false);

        $this->actingAs($user)->get(route('leave.index'))
            ->assertSee('Silakan isi alasan Anda sebelum mengajukan izin atau sakit.');

        $this->from(route('leave.index'))->post(route('leave.store'), [
            'request_type' => 'sakit',
            'reason' => 'Demam',
        ])->assertRedirect(route('leave.index'))
            ->assertSessionHasErrors('absence_photo');

        $this->assertDatabaseMissing('attendances', [
            'user_id' => $user->id,
            'status' => 'sakit',
        ]);
    }

    public function test_scan_page_shows_status_options_and_finish_button(): void
    {
        $user = User::factory()->create([
            'email' => 'karyawan2@example.com',
            'role' => 'karyawan',
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'token' => 'token-scan-456',
            'status' => 'pending',
        ]);

        $this->travelTo(now('Asia/Jakarta')->setTime(9, 11, 0));
        $this->verifyAttendanceLocation($user, $attendance);
        $response = $this->get(route('attendance.scan', ['user' => $user->id, 'token' => $attendance->token]));

        $response->assertOk();
        $response->assertSee('Maaf, Anda terlambat. Mohon isi alasan keterlambatan.');
        $response->assertSee('late-reason', false);
        $response->assertDontSee('option-hadir');
        $response->assertDontSee('option-izin');
        $response->assertDontSee('Buka pilihan presensi di HP');
    }

    public function test_hadir_is_available_at_exactly_eight_am(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(8, 0, 0));
        $user = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now('Asia/Jakarta')->toDateString(),
            'token' => 'exact-eight-am-token',
            'status' => 'pending',
        ]);
        $scanUrl = route('attendance.scan', ['user' => $user->id, 'token' => $attendance->token]);

        $this->verifyAttendanceLocation($user, $attendance);
        $this->get($scanUrl)->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'hadir',
        ]);
    }

    public function test_after_eight_am_scan_requires_a_reason_and_photo_and_records_private_late_evidence(): void
    {
        Storage::fake('local');
        $this->travelTo(now('Asia/Jakarta')->setTime(9, 11, 0));
        $user = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now('Asia/Jakarta')->toDateString(),
            'token' => 'late-after-nine-ten-token',
            'status' => 'pending',
        ]);
        $scanUrl = route('attendance.scan', ['user' => $user->id, 'token' => $attendance->token]);

        $this->verifyAttendanceLocation($user, $attendance);
        $this->get($scanUrl)
            ->assertOk()
            ->assertSee('Maaf, Anda terlambat. Mohon isi alasan keterlambatan.')
            ->assertSee('late-reason', false)
            ->assertSee('late-photo', false)
            ->assertDontSee('option-izin');

        $this->from($scanUrl)->post(route('scan.qr'), [
            'token' => $attendance->token,
            'user_id' => $user->id,
        ])->assertRedirect($scanUrl)
            ->assertSessionHasErrors('late_reason');

        $this->from($scanUrl)->post(route('scan.qr'), [
            'token' => $attendance->token,
            'user_id' => $user->id,
            'late_reason' => 'Kendaraan mengalami gangguan.',
        ])->assertRedirect($scanUrl)
            ->assertSessionHasErrors('late_photo');

        $this->post(route('scan.qr'), [
            'token' => $attendance->token,
            'user_id' => $user->id,
            'late_reason' => 'Kendaraan mengalami gangguan.',
            'late_photo' => UploadedFile::fake()->image('late-proof.jpg'),
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', 'Presensi terlambat berhasil dicatat.');

        $latePhotoPath = $attendance->fresh()->late_photo_path;
        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'telat',
            'reason' => 'Kendaraan mengalami gangguan.',
        ]);
        $this->assertNotNull($latePhotoPath);
        Storage::disk('local')->assertExists($latePhotoPath);
        $this->get(route('attendance.late-evidence.show', $attendance->id))
            ->assertOk()
            ->assertHeader('cache-control', 'no-store, private');
        $this->actingAs(User::factory()->create(['role' => 'karyawan']))
            ->get(route('attendance.late-evidence.show', $attendance->id))
            ->assertForbidden();
        $this->assertNull($attendance->fresh()->selfie_path);
    }

    public function test_late_scan_without_reason_becomes_alpha_at_seventeen(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now('Asia/Jakarta')->toDateString(),
            'token' => 'late-without-reason-token',
            'status' => 'pending',
        ]);
        $scanUrl = route('attendance.scan', ['user' => $user->id, 'token' => $attendance->token]);

        $this->travelTo(now('Asia/Jakarta')->setTime(9, 0, 0));
        $this->verifyAttendanceLocation($user, $attendance);
        $this->from($scanUrl)->post(route('scan.qr'), [
            'token' => $attendance->token,
            'user_id' => $user->id,
        ])->assertRedirect($scanUrl)->assertSessionHasErrors('late_reason');

        $this->assertSame('pending', $attendance->fresh()->status);
        $this->travelTo(now('Asia/Jakarta')->setTime(16, 59, 0));
        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $this->assertSame('pending', $attendance->fresh()->status);

        $this->travelTo(now('Asia/Jakarta')->setTime(17, 0, 0));
        $this->get(route('dashboard'))->assertOk()->assertSee('Alpha');
        $this->assertSame('alpha', $attendance->fresh()->status);
    }

    public function test_camera_scanner_supports_mobile_photo_capture_fallback(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);

        $response = $this->actingAs($user)->get(route('scan.camera'));

        $response->assertOk();
        $response->assertSee('capture="environment"', false);
        $response->assertSee(asset('js/html5-qrcode.min.js'), false);
        $response->assertSee('fileScanner.scanFile(file, false)', false);
        $response->assertSee("inversionAttempts: 'attemptBoth'", false);
        $response->assertSee('data-area-check-url="'.route('attendance.area.check').'"', false);
        $response->assertSee('Anda di luar area kantor.');
        $response->assertSee('navigator.geolocation.getCurrentPosition', false);
        $response->assertSee('Buka scanner aman di komputer ini');
        $response->assertDontSee('Ambil foto wajah');
        $response->assertSee('Scan QR code');
        $response->assertDontSee('selfie-upload-form');
        $response->assertSee('Kamera live diblokir oleh koneksi HTTP. Ambil foto QR untuk melanjutkan.');
        $response->assertSee('window.location.assign(localCameraLink.href)', false);
        $response->assertSee('Kamera sedang digunakan aplikasi lain.', false);
    }

    public function test_early_check_out_requires_and_saves_a_reason(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now('Asia/Jakarta')->toDateString(),
            'check_in' => '08:00:00',
            'token' => 'early-checkout-token',
            'status' => 'hadir',
        ]);

        $this->travelTo(now('Asia/Jakarta')->setTime(16, 30, 0));

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Alasan pulang cepat')
            ->assertSee('required', false);

        $this->actingAs($user)->post(route('qr.checkout', $attendance->id))
            ->assertSessionHasErrors('reason');
        $this->assertNull($attendance->fresh()->check_out);

        $this->post(route('qr.checkout', $attendance->id), [
            'reason' => 'Ada urusan keluarga mendesak.',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('Ada urusan keluarga mendesak.', $attendance->fresh()->early_checkout_reason);
        $this->assertSame('16:30:00', $attendance->fresh()->check_out);
    }

    public function test_check_out_at_or_after_five_pm_does_not_require_a_reason(): void
    {
        $user = User::factory()->create(['role' => 'karyawan']);
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => now('Asia/Jakarta')->toDateString(),
            'check_in' => '08:00:00',
            'token' => 'regular-checkout-token',
            'status' => 'hadir',
        ]);

        $this->travelTo(now('Asia/Jakarta')->setTime(17, 0, 0));

        $this->actingAs($user)->post(route('qr.checkout', $attendance->id))
            ->assertRedirect(route('dashboard'));

        $this->assertNull($attendance->fresh()->reason);
        $this->assertSame('17:00:00', $attendance->fresh()->check_out);
    }

    public function test_employee_can_submit_leave_and_sees_remaining_annual_quota(): void
    {
        $employee = User::factory()->create(['role' => 'karyawan']);
        $start = now('Asia/Jakarta')->addDay();
        $end = $start->copy()->addDays(2);

        $response = $this->actingAs($employee)->post(route('leave.store'), [
            'leave_start_date' => $start->toDateString(),
            'leave_end_date' => $end->toDateString(),
            'reason' => 'Acara keluarga',
        ]);

        $response->assertRedirect(route('leave.index'))
            ->assertSessionHas('success', 'Pengajuan cuti 3 hari berhasil dikirim dan menunggu persetujuan admin.');

        $this->assertDatabaseHas('attendances', [
            'user_id' => $employee->id,
            'status' => 'cuti_pending',
            'leave_status' => 'pending',
            'leave_days' => 3,
            'reason' => 'Acara keluarga',
        ]);

        $page = $this->get(route('leave.index'));
        $page->assertOk();
        $page->assertSee('Sisa cuti Anda');
        $page->assertSee('12');
        $page->assertSee('Pending');
        $page->assertSee('id="leave-duration-preview"', false)
            ->assertSee('Durasi cuti: ', false)
            ->assertSee('Math.floor((end - start) / 86400000) + 1', false);
    }

    public function test_employee_cannot_submit_another_leave_until_the_active_leave_ends(): void
    {
        $employee = User::factory()->create(['role' => 'karyawan']);
        $today = now('Asia/Jakarta')->toDateString();
        $leave = Attendance::create([
            'user_id' => $employee->id,
            'date' => $today,
            'token' => 'active-approved-leave',
            'status' => 'cuti',
            'leave_start_date' => now('Asia/Jakarta')->subDay()->toDateString(),
            'leave_end_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'leave_days' => 3,
            'leave_status' => 'approved',
        ]);
        $start = now('Asia/Jakarta')->addDays(3);

        $this->actingAs($employee)->get(route('leave.index'))
            ->assertOk()
            ->assertSee('Pengajuan cuti baru dapat dilakukan setelah cuti selesai.')
            ->assertDontSee('name="leave_start_date"', false);

        $this->from(route('leave.index'))->post(route('leave.store'), [
            'leave_start_date' => $start->toDateString(),
            'leave_end_date' => $start->copy()->addDay()->toDateString(),
            'reason' => 'Cuti berikutnya',
        ])->assertRedirect(route('leave.index'))
            ->assertSessionHas('error', 'Anda masih dalam masa cuti dan belum dapat mengajukan cuti baru.');

        $this->assertDatabaseMissing('attendances', [
            'user_id' => $employee->id,
            'reason' => 'Cuti berikutnya',
        ]);
    }

    public function test_employee_can_submit_leave_after_the_previous_leave_ends(): void
    {
        $employee = User::factory()->create(['role' => 'karyawan']);
        Attendance::create([
            'user_id' => $employee->id,
            'date' => now('Asia/Jakarta')->subDays(2)->toDateString(),
            'token' => 'finished-approved-leave',
            'status' => 'cuti',
            'leave_start_date' => now('Asia/Jakarta')->subDays(2)->toDateString(),
            'leave_end_date' => now('Asia/Jakarta')->subDay()->toDateString(),
            'leave_days' => 2,
            'leave_status' => 'approved',
        ]);
        $start = now('Asia/Jakarta')->addDay();

        $this->actingAs($employee)->post(route('leave.store'), [
            'leave_start_date' => $start->toDateString(),
            'leave_end_date' => $start->copy()->addDay()->toDateString(),
            'reason' => 'Cuti setelah selesai',
        ])->assertRedirect(route('leave.index'))
            ->assertSessionHas('success', 'Pengajuan cuti 2 hari berhasil dikirim dan menunggu persetujuan admin.');
    }

    public function test_leave_submission_cannot_exceed_remaining_twelve_days(): void
    {
        $employee = User::factory()->create(['role' => 'karyawan']);
        Attendance::create([
            'user_id' => $employee->id,
            'date' => now('Asia/Jakarta')->startOfYear()->toDateString(),
            'token' => 'approved-leave-10-days',
            'status' => 'cuti',
            'leave_start_date' => now('Asia/Jakarta')->startOfYear()->toDateString(),
            'leave_end_date' => now('Asia/Jakarta')->startOfYear()->addDays(9)->toDateString(),
            'leave_days' => 10,
            'leave_status' => 'approved',
        ]);

        $leaveStart = now('Asia/Jakarta')->copy()->addDays(7);
        $this->actingAs($employee)->from(route('leave.index'))->post(route('leave.store'), [
            'leave_start_date' => $leaveStart->toDateString(),
            'leave_end_date' => $leaveStart->copy()->addDays(2)->toDateString(),
            'reason' => 'Cuti tambahan',
        ])->assertRedirect(route('leave.index'))
            ->assertSessionHas('error', 'Pengajuan melebihi sisa cuti tahunan Anda. Sisa cuti saat ini 2 hari.');

        $this->assertDatabaseMissing('attendances', [
            'user_id' => $employee->id,
            'reason' => 'Cuti tambahan',
        ]);
    }

    public function test_admin_approves_leave_and_updates_remaining_quota(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'karyawan']);
        $leave = Attendance::create([
            'user_id' => $employee->id,
            'date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'token' => 'pending-admin-leave',
            'status' => 'cuti_pending',
            'reason' => 'Liburan keluarga',
            'leave_start_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'leave_end_date' => now('Asia/Jakarta')->addDays(3)->toDateString(),
            'leave_days' => 3,
            'leave_status' => 'pending',
        ]);

        $this->actingAs($admin)->post(route('leave.approve', $leave))
            ->assertRedirect()
            ->assertSessionHas('success', 'Pengajuan cuti telah disetujui.');

        $leave->refresh();
        $this->assertSame('cuti', $leave->status);
        $this->assertSame('approved', $leave->leave_status);
        $this->assertSame(3, $leave->leave_days);
        $this->assertNotNull($leave->leave_approved_at);
        $notification = $employee->notifications()->firstOrFail();
        $this->assertSame(LeaveApprovedNotification::class, $notification->type);
        $this->assertSame('Cuti Anda Disetujui', $notification->data['title']);

        $page = $this->actingAs($employee)->get(route('leave.index'));
        $page->assertOk();
        $page->assertSee('Sisa cuti Anda');
        $page->assertSee('9');
        $page->assertSee('Cuti disetujui');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('window.setInterval(pollWithErrorLogging, 15000)', false);
        $notificationResponse = $this->get(route('notifications.unread'));
        $notificationResponse->assertOk()
            ->assertJsonFragment([
                'title' => 'Cuti Anda Disetujui',
                'message' => 'Pengajuan cuti Anda dari '.\Illuminate\Support\Carbon::parse($leave->leave_start_date)->translatedFormat('d F Y')
                    .' sampai '.\Illuminate\Support\Carbon::parse($leave->leave_end_date)->translatedFormat('d F Y').' telah disetujui.',
            ]);
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_admin_cannot_approve_leave_for_a_date_with_recorded_attendance(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'karyawan']);
        $today = now('Asia/Jakarta')->toDateString();
        Attendance::create([
            'user_id' => $employee->id,
            'date' => $today,
            'token' => 'existing-attendance-today',
            'status' => 'hadir',
            'check_in' => '07:55:00',
        ]);
        $leave = Attendance::create([
            'user_id' => $employee->id,
            'date' => $today,
            'token' => 'pending-leave-today',
            'status' => 'cuti_pending',
            'reason' => 'Keperluan keluarga',
            'leave_start_date' => $today,
            'leave_end_date' => $today,
            'leave_days' => 1,
            'leave_status' => 'pending',
        ]);

        $this->actingAs($admin)->post(route('leave.approve', $leave))
            ->assertRedirect()
            ->assertSessionHas(
                'error',
                'Pengajuan tidak dapat disetujui karena karyawan sudah tercatat hadir pada tanggal tersebut.'
            );

        $this->assertSame('pending', $leave->fresh()->leave_status);
        $this->assertSame('cuti_pending', $leave->fresh()->status);
    }

    public function test_admin_rejects_leave_without_deducting_quota(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'karyawan']);
        $leave = Attendance::create([
            'user_id' => $employee->id,
            'date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'token' => 'rejected-admin-leave',
            'status' => 'cuti_pending',
            'reason' => 'Keperluan pribadi',
            'leave_start_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'leave_end_date' => now('Asia/Jakarta')->addDays(2)->toDateString(),
            'leave_days' => 2,
            'leave_status' => 'pending',
        ]);

        $this->actingAs($admin)->post(route('leave.reject', $leave))
            ->assertRedirect()
            ->assertSessionHas('success', 'Pengajuan cuti telah ditolak.');

        $leave->refresh();
        $this->assertSame('cuti_rejected', $leave->status);
        $this->assertSame('rejected', $leave->leave_status);

        $this->actingAs($employee)->get(route('leave.index'))
            ->assertOk()
            ->assertSee('12')
            ->assertSee('Cuti ditolak');
    }

    private function verifyAttendanceLocation(User $user, Attendance $attendance): void
    {
        $this->actingAs($user)->post(route('attendance.location.check'), [
            'token' => $attendance->token,
            'user_id' => $user->id,
            'latitude' => (float) config('attendance_geofence.latitude'),
            'longitude' => (float) config('attendance_geofence.longitude'),
        ])->assertRedirect(route('attendance.scan', [
            'user' => $user->id,
            'token' => $attendance->token,
        ]));
    }
}
