<?php

namespace Database\Seeders;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class LeaveDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create or update manager
        $manager = User::updateOrCreate(
            ['email' => 'admin@rivas.ir'],
            [
                'name' => 'ادمین',
                'password' => Hash::make('admin@1405'),
                'department' => 'ادمین',
                'role' => 'manager',
            ]
        );

        // Create or update technical team employees
        $techEmployees = [
            ['name' => 'علی رضایی', 'email' => 'ali.rezaei@company.ir', 'password' => Hash::make('password')],
            ['name' => 'مریم حسینی', 'email' => 'maryam.hosseini@company.ir', 'password' => Hash::make('password')],
            ['name' => 'محمد کریمی', 'email' => 'mohammad.karimi@company.ir', 'password' => Hash::make('password')],
        ];

        $techUsers = [];
        foreach ($techEmployees as $data) {
            $techUsers[] = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => $data['password'],
                    'department' => 'کارمند',
                    'role' => 'employee',
                ]
            );
        }

        $allDemoUserIds = array_merge(
            [$manager->id],
            array_column($techUsers, 'id')
        );

        // Clear existing demo leave requests to avoid duplication on re-seeding
        LeaveRequest::whereIn('user_id', $allDemoUserIds)->delete();
    }
}
