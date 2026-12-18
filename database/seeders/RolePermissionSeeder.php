<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminRole = Role::firstOrCreate(['code' => 'super_admin'], [
            'name' => 'Super Admin', 'scope' => 'platform',
            'description' => 'Administrator platform dengan akses penuh.', 'is_system' => true,
        ]);

        Role::firstOrCreate(['code' => 'event_admin'], [
            'name' => 'Event Admin', 'scope' => 'event',
            'description' => 'Administrator event dengan scope terbatas pada event yang ditugaskan.', 'is_system' => true,
        ]);

        Role::firstOrCreate(['code' => 'match_operator'], [
            'name' => 'Match Operator', 'scope' => 'match',
            'description' => 'Operator pertandingan dengan scope terbatas pada match yang ditugaskan.', 'is_system' => true,
        ]);

        $platformPermissions = [
            ['code' => 'platform.dashboard.view', 'name' => 'Melihat dashboard platform', 'module' => 'platform'],
            ['code' => 'users.view', 'name' => 'Melihat daftar akun internal', 'module' => 'iam'],
            ['code' => 'users.create', 'name' => 'Membuat akun internal', 'module' => 'iam'],
            ['code' => 'users.update', 'name' => 'Mengubah profil/status akun internal', 'module' => 'iam'],
            ['code' => 'users.deactivate', 'name' => 'Menonaktifkan akun', 'module' => 'iam'],
            ['code' => 'users.assign_platform_role', 'name' => 'Memberi/mencabut role platform', 'module' => 'iam'],
            ['code' => 'roles.view', 'name' => 'Melihat definisi role', 'module' => 'iam'],
            ['code' => 'roles.manage', 'name' => 'Membuat/memperbarui role', 'module' => 'iam'],
            ['code' => 'permissions.view', 'name' => 'Melihat katalog permission', 'module' => 'iam'],
            ['code' => 'permissions.manage', 'name' => 'Mengatur katalog dan mapping role-permission', 'module' => 'iam'],
            ['code' => 'sports.view', 'name' => 'Melihat master olahraga', 'module' => 'core'],
            ['code' => 'sports.create', 'name' => 'Membuat cabang olahraga', 'module' => 'core'],
            ['code' => 'sports.update', 'name' => 'Mengubah/menonaktifkan cabang olahraga', 'module' => 'core'],
            ['code' => 'sports.archive', 'name' => 'Menonaktifkan cabang olahraga', 'module' => 'core'],
            ['code' => 'events.view', 'name' => 'Melihat semua event', 'module' => 'core'],
            ['code' => 'events.create', 'name' => 'Membuat event', 'module' => 'core'],
            ['code' => 'events.update', 'name' => 'Mengubah event', 'module' => 'core'],
            ['code' => 'events.archive', 'name' => 'Mengarsipkan event', 'module' => 'core'],
            ['code' => 'teams.view', 'name' => 'Melihat master tim', 'module' => 'core'],
            ['code' => 'teams.create', 'name' => 'Membuat tim global', 'module' => 'core'],
            ['code' => 'teams.update', 'name' => 'Mengubah tim global', 'module' => 'core'],
            ['code' => 'teams.archive', 'name' => 'Mengarsipkan tim', 'module' => 'core'],
            ['code' => 'players.view', 'name' => 'Melihat master pemain', 'module' => 'core'],
            ['code' => 'players.create', 'name' => 'Membuat pemain global', 'module' => 'core'],
            ['code' => 'players.update', 'name' => 'Mengubah pemain global', 'module' => 'core'],
            ['code' => 'players.archive', 'name' => 'Mengarsipkan pemain', 'module' => 'core'],
            ['code' => 'competitions.view', 'name' => 'Melihat kompetisi', 'module' => 'competition'],
            ['code' => 'competitions.create', 'name' => 'Membuat kompetisi', 'module' => 'competition'],
            ['code' => 'competitions.update', 'name' => 'Mengubah kompetisi', 'module' => 'competition'],
            ['code' => 'competitions.archive', 'name' => 'Mengarsipkan kompetisi', 'module' => 'competition'],
            ['code' => 'registrations.view', 'name' => 'Melihat pengajuan pendaftaran', 'module' => 'registration'],
            ['code' => 'registrations.review', 'name' => 'Meninjau dan memutuskan pendaftaran', 'module' => 'registration'],
            ['code' => 'rosters.view', 'name' => 'Melihat roster kompetisi', 'module' => 'registration'],
            ['code' => 'rosters.manage', 'name' => 'Mengelola roster kompetisi', 'module' => 'registration'],
            ['code' => 'match_lineups.view', 'name' => 'Melihat DSP pertandingan', 'module' => 'match'],
            ['code' => 'match_lineups.manage', 'name' => 'Mengelola DSP inti/cadangan', 'module' => 'match'],
            ['code' => 'match_lineups.export_pdf', 'name' => 'Mengunduh PDF DSP', 'module' => 'match'],
            ['code' => 'matches.result.confirm', 'name' => 'Mengunci hasil pertandingan', 'module' => 'match'],
            ['code' => 'matches.result.correct', 'name' => 'Mengoreksi hasil pertandingan final', 'module' => 'match'],
            ['code' => 'matches.score.update', 'name' => 'Memperbarui skor pertandingan', 'module' => 'match'],
            ['code' => 'match_summaries.export_pdf', 'name' => 'Mengunduh PDF Match Summary', 'module' => 'match'],
            ['code' => 'match_summaries.finalize', 'name' => 'Memfinalkan dan merevisi Match Summary', 'module' => 'match'],
        ];

        $permissionIds = [];
        foreach ($platformPermissions as $permData) {
            $permission = Permission::firstOrCreate(['code' => $permData['code']], $permData);
            $permissionIds[] = $permission->id;
        }

        $superAdminRole->permissions()->syncWithoutDetaching($permissionIds);
        Role::where('code', 'event_admin')->firstOrFail()->permissions()->syncWithoutDetaching(
            Permission::whereIn('code', [
                'events.view', 'events.update', 'events.archive',
                'competitions.view', 'competitions.create', 'competitions.update', 'competitions.archive',
                'registrations.view', 'registrations.review', 'rosters.view', 'rosters.manage',
                'match_summaries.export_pdf', 'match_summaries.finalize',
            ])->pluck('id')
        );

        Role::where('code', 'match_operator')->firstOrFail()->permissions()->syncWithoutDetaching(
            Permission::whereIn('code', [
                'match_lineups.view', 'match_lineups.manage', 'match_lineups.export_pdf',
                'matches.score.update', 'matches.result.confirm', 'match_summaries.export_pdf',
            ])->pluck('id')
        );
    }
}
