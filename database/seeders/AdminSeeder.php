<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\OnboardingService;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function __construct(
        private readonly OnboardingService $onboarding,
    ) {}

    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@feloosy.app');
        $password = env('ADMIN_PASSWORD', 'Feloosy@2026');
        $name = env('ADMIN_NAME', 'مسؤول النظام');

        $admin = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'is_admin' => true,
                'plan' => 'business',
                'status' => 'active',
                'base_currency' => 'EGP',
                'locale' => 'ar',
            ],
        );

        $this->onboarding->bootstrap($admin);
    }
}
