<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\SchoolPhoto;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class SchoolPhotoController extends Controller
{
    public function index(): JsonResponse
    {
        $school = auth()->user()->adminSchool;

        if (!$school) {
            return response()->json(['message' => 'No school assigned.'], 403);
        }

        $photos = $school->photos()->latest()->get()->map(fn ($p) => [
            'id' => $p->id,
            'url' => $p->url,
            'file_path' => $p->file_path,
        ]);

        return response()->json(['photos' => $photos]);
    }

    public function store(Request $request): JsonResponse
    {
        $school = auth()->user()->adminSchool;

        if (!$school) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'photos'   => ['required', 'array', 'min:1'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        foreach ($request->file('photos') as $file) {
            $path = $file->store("schools/{$school->id}/photos", 'public');

            SchoolPhoto::create([
                'school_id' => $school->id,
                'file_path' => $path,
            ]);
        }

        $photos = $school->photos()->latest()->get()->map(fn ($p) => [
            'id' => $p->id,
            'url' => $p->url,
            'file_path' => $p->file_path,
        ]);

        return response()->json([
            'message' => 'Photos uploaded successfully.',
            'photos'  => $photos,
        ], 201);
    }

    public function destroy(int $id): JsonResponse
    {
        $school = auth()->user()->adminSchool;

        if (!$school) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $photo = SchoolPhoto::where('id', $id)->where('school_id', $school->id)->first();

        if (!$photo) {
            return response()->json(['message' => 'Photo not found.'], 404);
        }

        if ($photo->file_path && Storage::disk('public')->exists($photo->file_path)) {
            Storage::disk('public')->delete($photo->file_path);
        }

        $photo->delete();

        $photos = $school->photos()->latest()->get()->map(fn ($p) => [
            'id' => $p->id,
            'url' => $p->url,
            'file_path' => $p->file_path,
        ]);

        return response()->json([
            'message' => 'Photo deleted successfully.',
            'photos'  => $photos,
        ]);
    }
}
