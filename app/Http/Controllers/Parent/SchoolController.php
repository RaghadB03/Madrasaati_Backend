<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SchoolController extends Controller
{
    /**
     * Search page - returns JSON for React
     */
    public function index(Request $request): JsonResponse
    {
        $schools = School::query()
            // ✅ Spatie removed: no ->with(['media'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->q . '%');
            })
            ->when($request->filled('area'), fn ($q) => $q->where('area', $request->area))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->when($request->filled('level'), fn ($q) => $q->where('level', $request->level))
            ->orderBy('name')
            ->get()
            ->map(fn ($school) => [
                'id'       => $school->id,
                'name'     => $school->name,
                'slug'     => $school->slug,
                'area'     => $school->area,
                'category' => $school->category,
                'level'    => $school->level,
                'logo'     => $school->logo, // from accessor in School model
            ]);

        $filters = [
            'areas'      => School::distinct()->orderBy('area')->pluck('area'),
            'categories' => School::distinct()->orderBy('category')->pluck('category'),
            'levels'     => School::distinct()->orderBy('level')->pluck('level'),
        ];

        return response()->json([
            'schools'  => $schools,
            'filters'  => $filters,
            'meta'     => $request->only(['q', 'area', 'category', 'level']),
        ]);
    }

    /**
     * School profile page (PUBLIC)
     */
    public function show(School $school): JsonResponse
    {
        // ✅ Approved reviews only (as you already did)
        $approvedReviews = $school->reviews()
            ->where('status', 'approved')
            ->latest()
            ->get([
                'id',
                'school_id',
                'hygiene',
                'management',
                'education_quality',
                'parent_communication',
                'overall_rating',
                'comment',
                'status',
                'created_at',
            ]);

        $avg = $approvedReviews->avg('overall_rating');

        // ✅ Replace Spatie gallery with SchoolPhoto table
        $gallery = $school->photos()
            ->latest()
            ->get()
            ->map(fn ($p) => [
                'id'    => $p->id,
                'url'   => $p->url,     // accessor in SchoolPhoto model
                'thumb' => $p->url,     // no thumb generation now
                'name'  => basename($p->file_path ?? ''),
            ]);

        return response()->json([
            'school' => [
                'id'      => $school->id,
                'name'    => $school->name,
                'logo'    => $school->logo,
                'details' => $school,
                'gallery' => $gallery,
            ],
            'approvedReviews' => $approvedReviews,
            'avgRating'       => round((float) $avg, 1),
        ]);
    }

    /**
     * Get photos for a school
     */
    public function photos(School $school): JsonResponse
    {
        $photos = $school->photos()
            ->latest()
            ->get()
            ->map(fn ($p) => [
                'id'    => $p->id,
                'url'   => $p->url,
                'thumb' => $p->url,
                'name'  => basename($p->file_path ?? ''),
            ]);

        return response()->json(['photos' => $photos]);
    }
}

