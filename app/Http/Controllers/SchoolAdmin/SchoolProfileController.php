<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class SchoolProfileController extends Controller
{
    public function edit(): JsonResponse
    {
        $school = auth()->user()->adminSchool;

        if (!$school) {
            return response()->json(['message' => 'No school assigned to this admin.'], 404);
        }

        return response()->json([
            'school' => $school->fresh(), // includes appended `logo`
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $school = auth()->user()->adminSchool;

        if (!$school) {
            return response()->json(['message' => 'No school assigned to this admin.'], 404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'area' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'level' => ['nullable', 'string', 'max:255'],
            'gender_type' => ['nullable', 'in:boys,girls,mixed'],
            'president_name' => ['nullable', 'string', 'max:255'],
            'fees_range' => ['nullable', 'string', 'max:255'],
            'curriculum' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        // Update text fields
        $school->update(collect($validated)->except('logo')->toArray());

        // Upload logo (NO SPATIE)
        if ($request->hasFile('logo')) {
            // delete old logo if exists
            if ($school->logo_path && Storage::disk('public')->exists($school->logo_path)) {
                Storage::disk('public')->delete($school->logo_path);
            }

            $path = $request->file('logo')->store("schools/{$school->id}/logo", 'public');
            $school->update(['logo_path' => $path]);
        }

        return response()->json([
            'message' => 'Profile updated successfully',
            'school' => $school->fresh(), // includes `logo` URL
        ]);
    }
}
