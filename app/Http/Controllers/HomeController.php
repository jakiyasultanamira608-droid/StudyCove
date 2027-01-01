<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * The home page, with featured courses ranked by average rating (FR-10).
     */
    public function __invoke(): View
    {
        $featuredCourses = Course::approved()
            ->with(['instructors', 'category'])
            ->withRatings()
            ->withCount(['lessons', 'enrollments'])
            ->orderByRaw('reviews_avg_rating is null')
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('enrollments_count')
            ->latest()
            ->take(6)
            ->get();

        return view('home', [
            'featuredCourses' => $featuredCourses,
        ]);
    }
}
