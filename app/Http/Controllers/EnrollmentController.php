<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\User;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    public function store(Request $request, Course $course)
    {
        $student = $request->user();

        $enrollment = $course->enrollments()->where('student_id', $student->id)->first();

        if ($enrollment) {
            return response()->json([
                'message'  => 'You are already enrolled'
            ], 409);
        }

        if ($course->price > 0) {
            return response()->json([
                'message' => 'This course is not free'
            ], 403);
        }

        $course->enrollments()->create([
            'student_id' => $student->id,
            'granted_by' => null
        ]);

        return response()->json([
            'message' => 'You have successfully enrolled in this course'
        ], 201);
    }

    public function grantAccess(Request $request, Course $course)
    {
         if ($request->user()->role != 'admin' && $course->teacher_id != $request->user()->id) {
            return response()->json([
                'message' => 'Access denied'
            ], 403);
        }

        $request->validate([
            'student_id' => 'required|integer|exists:users,id'
        ]);

        $student = User::where('id', $request->student_id)->where('role', 'student')->first();

        if (!$student) {
            return response()->json([
                'message' => 'Student not found'
            ], 404);
        }

        $enrollment = $course->enrollments()->where('student_id', $student->id)->first();

        if ($enrollment) {
            return response()->json([
                'message' => 'Student is already enrolled'
            ], 409);
        }

       

        $course->enrollments()->create([
            'student_id' => $student->id,
            'granted_by' => $request->user()->id
        ]);

        return response()->json([
            'message' => 'Access granted successfully'
        ], 201);
    }
}
