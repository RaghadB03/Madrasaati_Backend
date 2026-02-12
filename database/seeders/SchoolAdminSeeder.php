<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\School;

class SchoolAdminSeeder extends Seeder
{
    public function run(): void
    {
        $admins = [
            [
                'email' => 'admin.noor@test.com',
                'school_name' => 'Al Noor International School',
            ],
            [
                'email' => 'admin.bpa@test.com',
                'school_name' => 'Benghazi Private Academy',
            ],
        ];

       
        $schoolAdminPassword = env('DEMO_SCHOOL_ADMIN_PASSWORD');

        if (! $schoolAdminPassword) {
            $this->command?->warn('DEMO_SCHOOL_ADMIN_PASSWORD is not set. Skipping school admin seeding.');
            return;
        }

        foreach ($admins as $data) {

            // Find  school
            $school = School::where('name', $data['school_name'])->first();

            if (! $school) {
                $this->command?->warn("School not found: {$data['school_name']}");
                continue;
            }

            // Create/update the admin user
            $admin = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name'            => 'School Admin - ' . $school->name,
                    'password'        => Hash::make($schoolAdminPassword),
                    'role'            => 'school_admin',
                    'phone'           => '0910000000',
                    'city'            => 'Benghazi',
                    'terms_accepted'  => true,
                ]
            );

            // Assign the admin to the school
            $school->update([
                'admin_user_id' => $admin->id,
            ]);
        }
    }
}
