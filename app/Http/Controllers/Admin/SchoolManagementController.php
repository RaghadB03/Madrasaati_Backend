<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SchoolManagementController extends Controller
{
    public function index(): JsonResponse
    {
        $schools = School::with(['admin'])
            ->latest()
            ->paginate(15)
            ->through(fn($school) => [
                'id' => $school->id, // ✅ FIXED
                'name' => $school->name,
                'slug' => $school->slug,
                'area' => $school->area,
                'category' => $school->category,
                'level' => $school->level,
                'logo' => $school->logo, // comes from accessor
                'admin' => $school->admin ? [
                    'id' => $school->admin->id,
                    'name' => $school->admin->name,
                    'email' => $school->admin->email,
                ] : null,
                'created_at' => $school->created_at->format('Y-m-d'),
            ]);

        return response()->json($schools);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'email'       => ['nullable', 'email', 'max:255'],
            'phone'       => ['nullable', 'string', 'max:20'],
            'area'        => ['required', 'string', 'max:255'],
            'category'    => ['required', 'string', 'max:255'],
            'level'       => ['required', 'string', 'max:255'],
            'gender_type' => ['required', 'in:boys,girls,mixed'],
            'logo'        => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'photos'      => ['nullable', 'array'],
            'photos.*'    => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);

        $data['slug'] = $this->generateUniqueSlug($data['name']);
        $school = School::create(collect($data)->except(['logo','photos'])->toArray());

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store("schools/{$school->id}/logo", 'public');
            $school->update(['logo_path' => $path]);
        }

        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $file) {
                $path = $file->store("schools/{$school->id}/photos", 'public');
                $school->photos()->create(['file_path' => $path]);
            }
        }

        return response()->json([
            'message' => 'School created successfully.',
            'school' => $school->fresh()->load(['admin', 'photos']),
        ], 201);
    }

    public function show($slug): JsonResponse
    {
        $school = School::with(['admin', 'photos'])
            ->where('slug', $slug)
            ->first();

        if (!$school) {
            return response()->json(['message' => 'School not found. It may have been deleted.'], 404);
        }

        return response()->json([
            'school' => $school,
            'logo_url' => $school->logo,
            'gallery' => $school->photos->map(fn ($p) => [
                'id' => $p->id,
                'url' => $p->url,
                'name' => basename($p->file_path),
            ]),
        ]);
    }

    public function update(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'area'          => ['required', 'string'],
            'category'      => ['required', 'string', 'max:255'],
            'level'         => ['required', 'string', 'max:255'],
            'gender_type'   => ['required', 'in:boys,girls,mixed'],
            'logo'          => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'photos'        => ['nullable', 'array'],
            'photos.*'      => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'delete_photos' => ['nullable', 'array'],
            'delete_photos.*' => ['integer'],
        ]);

        if ($data['name'] !== $school->name) {
            $data['slug'] = $this->generateUniqueSlug($data['name']);
        }

        $school->update(collect($data)->except(['logo','photos','delete_photos'])->toArray());

        if ($request->hasFile('logo')) {
            if ($school->logo_path && Storage::disk('public')->exists($school->logo_path)) {
                Storage::disk('public')->delete($school->logo_path);
            }
            $path = $request->file('logo')->store("schools/{$school->id}/logo", 'public');
            $school->update(['logo_path' => $path]);
        }

        if ($request->has('delete_photos')) {
            $ids = $request->input('delete_photos', []);
            $toDelete = $school->photos()->whereIn('id', $ids)->get();

            foreach ($toDelete as $p) {
                if ($p->file_path && Storage::disk('public')->exists($p->file_path)) {
                    Storage::disk('public')->delete($p->file_path);
                }
                $p->delete();
            }
        }

        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $file) {
                $path = $file->store("schools/{$school->id}/photos", 'public');
                $school->photos()->create(['file_path' => $path]);
            }
        }

        return response()->json([
            'message' => 'School updated.',
            'school' => $school->fresh()->load(['admin', 'photos']),
        ]);
    }

    private function generateUniqueSlug(string $name): string
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $count = 2;

        while (School::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $count++;
        }

        return $slug;
    }

    public function assignAdmin(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'existing_admin_id' => ['nullable', 'exists:users,id'],
            'new_admin_name' => ['nullable', 'string', 'max:255'],
            'new_admin_email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'new_admin_password' => ['nullable', 'string', 'min:8'],
        ]);

        $admin = null;

        if (!empty($data['existing_admin_id'])) {
            $admin = User::findOrFail($data['existing_admin_id']);
        } elseif (!empty($data['new_admin_email'])) {
            $admin = User::create([
                'name' => $data['new_admin_name'],
                'email' => $data['new_admin_email'],
                'password' => Hash::make($data['new_admin_password']),
                'role' => 'school_admin',
                'terms_accepted' => true,
            ]);
        }

        if (!$admin) {
            return response()->json(['error' => 'No admin provided'], 422);
        }

        $school->update(['admin_user_id' => $admin->id]);

        return response()->json([
            'message' => 'Admin assigned successfully.',
            'school' => $school->fresh()->load('admin'),
        ]);
    }

    public function schoolAdmins(): JsonResponse
    {
        $admins = User::where('role', 'school_admin')
            ->select('id', 'name', 'email')
            ->get();

        return response()->json(['admins' => $admins]);
    }
}
