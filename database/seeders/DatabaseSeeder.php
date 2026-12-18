<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('OWNER_EMAIL');
        $password = env('OWNER_PASSWORD');

        if (! $email || ! $password) {
            throw new RuntimeException('Set OWNER_EMAIL and OWNER_PASSWORD before running the production seeder.');
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => env('OWNER_NAME', 'Private Cloud Owner'),
                'password' => Hash::make($password),
            ],
        );
    }
}
