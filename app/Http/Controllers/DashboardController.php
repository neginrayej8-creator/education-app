<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function student(Request $request)
    {
        $user = $request->user();

        $courses = $user->enrollments()->with('course')->get();

        return response()->json([
            'user' => [
                'name' => $user->name,
                'email' => $user->email
            ],
            'courses' => $courses,
            'courses_count' => $courses->count()
        ]);
    }

    public function teacher(Request $request)
    {
        $user = $request->user();

        $courses = $user->courses()
            ->with([
                'sections.lessons',
                'enrollments.student:id,name'
            ])
            ->get();

        return response()->json([
            'user' => [
                'name' => $user->name,
                'email' => $user->email
            ],
            'courses' => $courses,
            'courses_count' => $courses->count()
        ]);
    }

    public function admin()
    {
        $users = User::all();
        $courses = Course::all();

        return response()->json([
            'users_count' => $users->count(),
            'students_count' => User::where('role', 'student')->count(),
            'teachers_count' => User::where('role', 'teacher')->count(),
            'courses_count' => $courses->count(),
            'users' => $users,
            'courses' => $courses
        ]);
    }
}
