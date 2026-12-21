<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Models\Division;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateShippingTvAccount extends Command
{
    protected $signature = 'shipping:tv-account {username=villa-shipping-tv} {--reset-password : Generate a new password for an existing TV account}';

    protected $description = 'Create a dedicated read-only Villa Shipping TV map account';

    public function handle(): int
    {
        $username = (string) $this->argument('username');
        if (! preg_match('/^[a-zA-Z0-9_-]{3,60}$/', $username)) {
            $this->error('Use 3-60 letters, numbers, underscores or hyphens for the username.');
            return self::FAILURE;
        }
        $division = Division::whereRaw('LOWER(name) = ?', ['villa shipping lines'])->first();
        if (! $division) {
            $this->error('Villa Shipping Lines company was not found.');
            return self::FAILURE;
        }
        $existing = User::where('username', $username)->first();
        if ($existing && (! $existing->is_shipping_tv || (int) $existing->division_id !== $division->id)) {
            $this->error('That username belongs to another account. No changes were made.');
            return self::FAILURE;
        }
        if ($existing && ! $this->option('reset-password')) {
            $this->info('TV account already exists. Its password and settings were preserved.');
            $this->line('Map URL: '.route('shipping.tv.map'));
            return self::SUCCESS;
        }

        $password = Str::random(24);
        DB::transaction(function () use ($existing, $division, $username, $password): void {
            $department = Department::firstOrCreate(['division_id' => $division->id, 'name' => 'TV Display']);
            $account = $existing ?? new User;
            $account->forceFill([
                'name' => 'Villa Shipping', 'lastname' => 'TV Display', 'username' => $username,
                'email' => $existing?->email ?? $username.'@display.invalid', 'password' => $password,
                'role' => 'staff', 'is_admin' => false, 'is_shipping_tv' => true,
                'access_role_id' => null, 'position_id' => null,
                'division_id' => $division->id, 'department_id' => $department->id,
                'must_change_password' => false, 'status' => true, 'remember_token' => null,
            ])->save();
        });
        $this->info('TV map account ready. Save these credentials; the password is not stored in plain text.');
        $this->line('Username: '.$username);
        $this->line('Password: '.$password);
        $this->line('Map URL: '.route('shipping.tv.map'));

        return self::SUCCESS;
    }
}
