<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class ProvisionAdmin extends Command
{
    protected $signature = 'admin:provision';

    protected $description = 'Provision a Super Admin user interactively without exposing the password';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Interactive terminal required; passwords must not be passed as CLI arguments.');

            return self::FAILURE;
        }
        $this->warn('This creates a new platform Super Admin with privileged access.');
        if (! $this->confirm('Create this privileged account?', false)) {
            return self::FAILURE;
        }

        $email = text(
            label: 'Email address',
            required: true,
            validate: fn ($v) => filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'Email tidak valid'
        );

        $email = strtolower(trim($email));

        if (User::where('email', $email)->exists()) {
            $this->error("User dengan email {$email} sudah ada.");

            return self::FAILURE;
        }

        $name = text(
            label: 'Full name',
            required: true
        );

        $plainPassword = password(
            label: 'Password',
            required: true
        );

        $validator = Validator::make([
            'email' => $email,
            'name' => $name,
            'password' => $plainPassword,
        ], [
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'name' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'min:12', 'max:72'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $superAdminRole = Role::where('code', 'super_admin')->where('scope', 'platform')->first();

        if (! $superAdminRole) {
            $this->error('Role super_admin tidak ditemukan. Jalankan seeder RolePermissionSeeder terlebih dahulu.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($name, $email, $plainPassword, $superAdminRole): void {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($plainPassword),
            ]);
            $user->roles()->attach($superAdminRole->id);
            DB::table('activity_logs')->insert([
                'action' => 'users.provisioned_cli',
                'subject_type' => 'user',
                'subject_id' => $user->id,
                'after_data' => json_encode(['role' => 'super_admin', 'source' => 'interactive_cli'], JSON_THROW_ON_ERROR),
                'occurred_at' => now(),
            ]);
        });
        $this->info('Super Admin created. Provisioning audit recorded.');

        return self::SUCCESS;
    }
}
