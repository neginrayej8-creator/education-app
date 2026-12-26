<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SectionController extends Controller
{

    public function index(Request $request, Course $course)
    {
        $user = $request->user();

        if ($user->role == 'teacher' && $course->teacher_id != $user->id) {
            return response()->json([
                'message' => 'Access denied'
            ], 403);
        }

        if ($user->role == 'student') {
            $enrollment = $course->enrollments()
                ->where('student_id', $user->id)
                ->first();

            if (!$enrollment) {
                return response()->json([
                    'message' => 'You are not enrolled in this course'
                ], 403);
            }
        }

        return response()->json($course->sections()->get());
    }

    public function store(Request $request, Course $course)
    {

        $request->validate([
            'title' => 'required|string|min:4',
            'description' => 'nullable|string',
            'order' => 'required|integer|min:1'
        ]);

        if ($request->user()->role != 'admin' && $course->teacher_id != $request->user()->id) {
            return response()->json([
                'message' => 'Access denied'
            ], 403);
        }


        $section = $course->sections()->create([
            'title' => $request->title,
            'description' => $request->description,
            'order' => $request->order
        ]);

        return response()->json($section, 201);
    }
    public function update(Request $request, Section $section)
    {
        $request->validate([
            'title' => 'sometimes|required|string|min:4',
            'description' => 'sometimes|nullable|string',
            'order' => 'sometimes|required|integer|min:1'
        ]);

        if ($request->user()->role != 'admin' && $section->course->teacher_id != $request->user()->id) {
            return response()->json([
                'message' => 'Access denied'
            ], 403);
        }

        $section->update([
            'title' => $request->title ?? $section->title,
            'description' => $request->has('description') ? $request->description : $section->description,
            'order' => $request->order ?? $section->order
        ]);

        return response()->json($section, 200);
    }

    public function destroy(Request $request, Section $section)
    {
        if ($request->user()->role != 'admin' && $section->course->teacher_id != $request->user()->id) {
            return response()->json([
                'message' => 'Access denied'
            ], 403);
        }

        $lessons = $section->lessons;

        $files = [];

        foreach ($lessons as $lesson) {
            if ($lesson->video) {
                $files[] = $lesson->video;
            }

            if ($lesson->file) {
                $files[] = $lesson->file;
            }
        }

        DB::transaction(function () use ($section) {

            $section->lessons()->delete();

            $section->delete();
        });

        foreach ($files as $file) {
            Storage::delete($file);
        }

        return response()->json([
            'message' => 'Section and its lessons deleted successfully'
        ], 200);
    }
}
