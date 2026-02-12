<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\JsonResponse;

class PublishedReviewController extends Controller
{
    public function index(): JsonResponse
    {
        $school = auth()->user()->adminSchool;
        abort_unless($school, 403);


        $reviews = Review::query()
            ->where('school_id', $school->id)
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

                // reporting fields (optional)
                'is_reported',
                'report_status',
            ]);

        return response()->json([
            'reviews' => $reviews
        ]);
    }
}
