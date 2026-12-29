<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        // Force view=grid when no view parameter is present (redirect before any processing)
        if (!$request->has('view')) {
            return redirect()->route('courses.index', array_merge($request->all(), ['view' => 'grid']));
        }

        $query = Course::published()
            ->with(['category', 'instructor', 'instructors', 'ratings'])
            ->withCount(['enrollments', 'ratings', 'lectures as total_lessons_count' => function ($q) {
                $q->where('is_published', true); // lesson count shown on the course card
            }]);

        // Category filter
        if ($request->filled('categories')) {
            $query->whereIn('category_id', $request->categories);
        }

        // Price filter
        if ($request->filled('price')) {
            if ($request->price === 'free') {
                $query->where('is_free', true);
            } elseif ($request->price === 'paid') {
                $query->where('is_free', false);
            }
        }

        // Level filter - removed as level field doesn't exist in courses table
        // if ($request->filled('level')) {
        //     $query->where('level', $request->level);
        // }

        // Rating filter
        if ($request->filled('rating')) {
            $query->where('average_rating', '>=', $request->rating);
        }

        // Sorting
        switch ($request->get('sort', 'latest')) {
            case 'popular':
                $query->orderBy('enrolled_students', 'desc');
                break;
            case 'rating':
                $query->orderBy('average_rating', 'desc');
                break;
            case 'price_low':
                $query->orderBy('price', 'asc');
                break;
            case 'price_high':
                $query->orderBy('price', 'desc');
                break;
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }

        $courses = $query->paginate(12)->appends($request->query());

        // View mode: grid or list (already validated by redirect above)
        $viewMode = $request->get('view', 'grid');
        if (!in_array($viewMode, ['grid', 'list'], true)) {
            $viewMode = 'grid';
        }

        $categories = CourseCategory::active()
            ->withCount('courses')
            ->orderBy('name')
            ->get();

        return view('courses.index', compact('courses', 'categories', 'viewMode'));
    }

    public function show(Course $course)
    {
        $course->load(['instructor', 'instructors', 'category', 'sections.lectures', 'ratings.user', 'publishedHomework']);
        $relatedCourses = Course::published()
            ->where('category_id', $course->category_id)
            ->where('id', '!=', $course->id)
            ->with(['category', 'instructor', 'instructors', 'ratings'])
            ->withCount(['enrollments', 'ratings'])
            ->latest()
            ->take(12)
            ->get();
        $totalStudents = $course->enrollments()->count();
        $averageRating = $course->ratings()->avg('rating');
        $totalRatings = $course->ratings()->count();
        $isEnrolled = Auth::check() ? Auth::user()->hasCourseAccess($course->id) : false;
        $isPendingEnrollment = Auth::check() ? Auth::user()->hasPendingEnrollment($course->id) : false;
        $userEnrollment = Auth::check() ? $course->getUserEnrollment(Auth::user()) : null;
        return view('courses.detail', compact(
            'course', 'relatedCourses', 'totalStudents', 'averageRating', 'totalRatings', 'isEnrolled', 'isPendingEnrollment', 'userEnrollment'
        ));
    }

    public function search(Request $request)
    {
        // Same data as the category page cards; drafts never appear in public search
        $query = Course::published()
            ->with(['instructor', 'instructors', 'category'])
            ->withCount(['lectures as total_lessons_count' => function ($q) {
                $q->where('is_published', true);
            }])
            ->withAvg('ratings', 'rating');
        $searchQuery = $request->get('q', '');

        if ($request->filled('q')) {
            $query->searchName($request->q);
        }

        // Apply category filter if provided
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        // Apply sorting
        $sort = $request->get('sort', 'newest');
        switch ($sort) {
            case 'popular':
                $query->withCount('enrollments')->orderByDesc('enrollments_count');
                break;
            case 'price_low':
                $query->orderBy('price');
                break;
            case 'price_high':
                $query->orderByDesc('price');
                break;
            case 'newest':
            default:
                $query->orderByDesc('created_at');
                break;
        }

        $courses = $query->paginate(12)->withQueryString();

        // Get categories for the sidebar filter
        $categories = CourseCategory::active()
            ->withCount(['courses as matching_courses_count' => function($query) use ($searchQuery) { // courses_count is an accessor that ignores the search
                $query->where('status', 'published');
                if ($searchQuery) {
                    $query->searchName($searchQuery);
                }
            }])
            ->orderBy('name')
            ->get();

        return view('courses.search', compact('courses', 'searchQuery', 'categories'));
    }

    public function category(CourseCategory $category)
    {
        $courses = $category->courses()
            ->where('status', 'published') // Only show published courses, exclude drafts
            ->with(['instructor', 'instructors', 'category'])
            ->withCount(['lectures as total_lessons_count' => function($query) {
                $query->where('is_published', true); // Only count published lectures
            }])
            ->withAvg('ratings', 'rating')
            ->orderBy('created_at', 'desc')
            ->paginate(12);
        
        return view('pages.category-show', compact('category', 'courses'));
    }
}
