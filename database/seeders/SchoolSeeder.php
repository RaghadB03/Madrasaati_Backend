<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\User;
use App\Models\SchoolPhoto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class SchoolSeeder extends Seeder
{
    public function run(): void
    {
        $admin1 = User::updateOrCreate(
            ['email' => 'john@schooladmin.com'],
            [
                'name' => 'John Smith',
                'password' => Hash::make('password'),
                'role' => 'school_admin',
                'terms_accepted' => true,
            ]
        );

        $admin2 = User::updateOrCreate(
            ['email' => 'jane@schooladmin.com'],
            [
                'name' => 'Jane Doe',
                'password' => Hash::make('password'),
                'role' => 'school_admin',
                'terms_accepted' => true,
            ]
        );

        $schools = [
            [
                'name' => 'Al Noor International School',
                'email' => 'info@alnoor.test',
                'phone' => '0912345678',
                'address' => 'Main Street, Al-Fuwayhat',
                'area' => 'Benghazi - Al-Fuwayhat',
                'category' => 'international',
                'level' => 'primary',
                'gender_type' => 'mixed',
                'president_name' => 'Dr. Ahmed Ali',
                'fees_range' => '2000–6000 LYD',
                'curriculum' => 'International',
                'admin_user_id' => $admin1->id,
            ],
            [
                'name' => 'Benghazi Private Academy',
                'email' => 'contact@bpa.test',
                'phone' => '0923456789',
                'address' => 'Al-Kish District',
                'area' => 'Benghazi - Al-Kish',
                'category' => 'private',
                'level' => 'secondary',
                'gender_type' => 'girls',
                'president_name' => 'Ms. Salwa Omar',
                'fees_range' => '1500–4000 LYD',
                'curriculum' => 'National',
                'admin_user_id' => $admin2->id,
            ],
            [
                'name' => 'Future Stars Kindergarten',
                'email' => 'hello@futurestars.test',
                'phone' => '0945678901',
                'address' => 'Near Park, Al-Sabre',
                'area' => 'Benghazi - Al-Sabre',
                'category' => 'private',
                'level' => 'kindergarten',
                'gender_type' => 'mixed',
                'president_name' => 'Mr. Mustafa Nasser',
                'fees_range' => '800–2000 LYD',
                'curriculum' => 'National',
                'admin_user_id' => null,
            ],
        ];

        foreach ($schools as $schoolData) {
            $slug = Str::slug($schoolData['name']);

            $school = School::updateOrCreate(
                ['slug' => $slug],
                array_merge($schoolData, [
                    'slug' => $slug,
                    'logo_path' => $schoolData['logo_path'] ?? null, // keep safe
                ])
            );

            /**
             * ✅ LOGO: download and store path in logo_path
             * source uses picsum like before
             */
            $logoUrl = 'https://picsum.photos/seed/' . $school->slug . '/400/300';
            $logoPath = $this->downloadToPublicDisk($logoUrl, "logos/{$school->slug}");

            if ($logoPath) {
                $school->update(['logo_path' => $logoPath]);
            }

            /**
             * ✅ GALLERY: download 5 images and store in school_photos table
             */
            for ($i = 1; $i <= 5; $i++) {
                $photoUrl = 'https://picsum.photos/seed/' . $school->slug . $i . '/800/600';
                $photoPath = $this->downloadToPublicDisk($photoUrl, "schools/{$school->slug}");

                if ($photoPath) {
                    SchoolPhoto::create([
                        'school_id' => $school->id,
                        'file_path' => $photoPath,
                    ]);
                }
            }
        }

        // (optional) You already have SuperAdminSeeder, but keeping these demo users is fine.
        User::updateOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'terms_accepted' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'parent@example.com'],
            [
                'name' => 'Parent User',
                'password' => Hash::make('password'),
                'role' => 'parent',
                'terms_accepted' => true,
            ]
        );
    }

    /**
     * Downloads a remote image and stores it in storage/app/public/...
     * Returns stored relative path like "logos/x/uuid.jpg" or null on failure.
     */
    private function downloadToPublicDisk(string $url, string $folder): ?string
    {
        try {
            $response = Http::timeout(15)->get($url);

            if (! $response->successful()) {
                return null;
            }

            $contentType = $response->header('Content-Type', '');
            $ext = $this->guessExtension($contentType) ?? 'jpg';

            $filename = Str::uuid() . '.' . $ext;
            $path = trim($folder, '/') . '/' . $filename;

            Storage::disk('public')->put($path, $response->body());

            return $path;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function guessExtension(string $contentType): ?string
    {
        return match (true) {
            str_contains($contentType, 'png') => 'png',
            str_contains($contentType, 'webp') => 'webp',
            str_contains($contentType, 'jpeg') => 'jpg',
            str_contains($contentType, 'jpg') => 'jpg',
            default => null,
        };
    }
}
