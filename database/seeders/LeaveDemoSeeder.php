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
        // $manager = User::updateOrCreate(
        //     ['email' => 'admin@rivas.ir'],
        //     [
        //         'username' => 'admin',
        //         'name' => 'ادمین',
        //         'password' => Hash::make('admin1405'),
        //         'department' => 'ادمین',
        //         'role' => 'manager',
        //     ]
        // );

        // // Create or update technical team employees
        // $techEmployees = [
        //     ['name' => 'مهرداد امینی', 'email' => 'mehrdad@rivasapps.ir', 'username' => 'mehrdad', 'password' => Hash::make('mehrdad123')],
        //     ['name' => 'حسین رحیمی', 'email' => 'HosseinRahimi@rivasapps.ir', 'username' => 'HosseinRahimi', 'password' => Hash::make('h2951376')],
        //     ['name' => 'عرفان عاشری', 'email' => 'ErfanAsheri@rivasapps.ir', 'username' => 'ErfanAsheri', 'password' => Hash::make('Erfan20021381')],
        //     ['name' => 'مسعود امیری', 'email' => 'masoudA@rivasapps.ir', 'username' => 'masoudA', 'password' => Hash::make('1377masoud')],
        //     ['name' => 'حسین افسونی', 'email' => 'Hussein@rivasapps.ir', 'username' => 'Hussein', 'password' => Hash::make('uuuuuuuu')],
        //     ['name' => 'علی معنوی', 'email' => 'manavi@rivasapps.ir', 'username' => 'manavi', 'password' => Hash::make('manavi1405')],
        //     ['name' => 'مصطفی فتاحی', 'email' => 'mosbln@rivasapps.ir', 'username' => 'mosbln', 'password' => Hash::make('mosi1140')],
        //     ['name' => 'مجتبی اکبری فر', 'email' => 'Mojak@rivasapps.ir', 'username' => 'Mojak', 'password' => Hash::make('kajom80')],
        //     ['name' => 'فرامرز مصطفی پور', 'email' => 'Farra@rivasapps.ir', 'username' => 'Farra', 'password' => Hash::make('Farra5489')],
        //     ['name' => 'بهراد سالاری', 'email' => 'behrad@rivasapps.ir', 'username' => 'behrad', 'password' => Hash::make('Behradsalari1381@')],
        //     ['name' => 'محمد حیدری', 'email' => 'M.HEYDARY@rivasapps.ir', 'username' => 'M.HEYDARY', 'password' => Hash::make('Mohammad78$$')],
        //     ['name' => 'مهدی انصاری', 'email' => 'Ansari@rivasapps.ir', 'username' => 'Ansari', 'password' => Hash::make('ansari1405')],
        //     ['name' => 'نیما لقایی', 'email' => 'Nima@rivasapps.ir', 'username' => 'Nima', 'password' => Hash::make('nima1379')],
        // ];

        // $techUsers = [];
        // foreach ($techEmployees as $data) {
        //     $techUsers[] = User::updateOrCreate(
        //         ['email' => $data['email']],
        //         [
        //             'username' => $data['username'],
        //             'name' => $data['name'],
        //             'password' => $data['password'],
        //             'department' => 'کارمند',
        //             'role' => 'employee',
        //         ]
        //     );
        // }

        // $allDemoUserIds = array_merge(
        //     [$manager->id],
        //     array_column($techUsers, 'id')
        // );

        // // Clear existing demo leave requests to avoid duplication on re-seeding
        // LeaveRequest::whereIn('user_id', $allDemoUserIds)->delete();

        LeaveRequest::updateOrCreate([
            'user_id' => 7,
            'type' => 'remote',
            'start_date' => '2026-12-5',
            'end_date' => '2026-12-5',
            'start_time' => null,
            'end_time' => null,
            'note' => null,
            'status' => 'pending',
            'approved_by' => 7,
            'approved_at' => '2026-12-5',
            'created_at' => '2026-12-06 09:25:13',
            'updated_at' => '2026-12-06 09:25:13',
        ]);
    }
}
