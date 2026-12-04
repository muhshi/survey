<?php

use App\Models\Survey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('configure command assigns super_admin to target pegawai and viewer to admin@gmail.com', function () {
    Permission::firstOrCreate(['name' => 'ViewAny:Survey', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'View:Survey', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'Update:Survey', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'Delete:Survey', 'guard_name' => 'web']);

    $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $pegawai = Role::firstOrCreate(['name' => 'pegawai', 'guard_name' => 'web']);

    $legacyAdmin = User::factory()->create(['email' => 'admin@gmail.com']);
    $legacyAdmin->assignRole($superAdmin);

    $muhshi = User::factory()->create(['email' => 'abdul.muhshi@bps.go.id']);
    $muhshi->assignRole([$superAdmin, $pegawai]);

    $adib = User::factory()->create(['email' => 'muammal.adib@bps.go.id']);
    $adib->assignRole($pegawai);

    $this->artisan('app:configure-viewer-and-super-admins')->assertSuccessful();

    expect($legacyAdmin->fresh()->getRoleNames()->all())->toBe(['viewer'])
        ->and($muhshi->fresh()->hasRole('super_admin'))->toBeTrue()
        ->and($adib->fresh()->hasRole('super_admin'))->toBeTrue()
        ->and($adib->fresh()->hasRole('pegawai'))->toBeTrue();

    $this->actingAs($legacyAdmin->fresh());

    expect(Gate::allows('viewAny', Survey::class))->toBeTrue()
        ->and(Gate::allows('create', Survey::class))->toBeFalse()
        ->and(Gate::allows('deleteAny', Survey::class))->toBeFalse();
});
