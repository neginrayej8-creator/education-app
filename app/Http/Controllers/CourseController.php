<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CourseController extends Controller
{
    public function index()
    {
        $courses = Cache::remember('courses', 300, function () {
            return Course::all();
        });

        return response()->json($courses);
    }

    public function show(Course $course)
    {

        return response()->json($course);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|min:4',
            'description' => 'required|string|min:4',
            'price' => 'required|numeric|min:0',
            'cover_image' => 'nullable|max:5000|image'
        ]);

        if ($request->user()->role == 'admin') {

            $request->validate([
                'teacher_id' => 'required|exists:users,id'
            ]);

            $teacher = User::where('id', $request->teacher_id)
                ->where('role', 'teacher')
                ->first();

            if (!$teacher) {
                return response()->json([
                    'message' => 'Teacher not found'
                ], 404);
            }
        } else {
            $teacher = $request->user();
        }

        $filename = null;

        if ($request->hasFile('cover_image')) {
            $filename = time() . '_' . $request->cover_image->getClientOriginalName();

            $filename = $request->cover_image->storeAs('images', $filename);
        }

        $course = $teacher->courses()->create([
            'title' => $request->title,
            'description' => $request->description,
            'price' => $request->price,
            'cover_image' => $filename
        ]);

        Cache::forget('courses');

        return response()->json($course, 201);
    }

    public function update(Request $request, Course $course)
    {
        $request->validate([
            'title' => 'sometimes|required|string|min:4',
            'description' => 'sometimes|required|string|min:4',
            'price' => 'sometimes|required|numeric|min:0',
            'cover_image' => 'sometimes|nullable|max:5000|image'
        ]);

        if ($request->user()->role != 'admin' && $course->teacher_id != $request->user()->id) {
            return response()->json([
                'message' => 'Access denied'
            ], 403);
        }

        $coverPath = $course->cover_image;
        if ($request->hasFile('cover_image')) {
            if ($course->cover_image) {
                Storage::delete($course->cover_image);
            }
            $coverPath = $request->file('cover_image')->store('images');
        }

        $course->update([
            'title' => $request->title ??  $course->title,
            'description' => $request->has('description') ? $request->description :  $course->description,
            'price' => $request->price  ??  $course->price,
            'cover_image' => $request->hasFile('cover_image')  ?  $coverPath :  $course->cover_image,
        ]);

        Cache::forget('courses');

        return response()->json($course, 200);
    }


    public function destroy(Request $request, Course $course)
    {
        if ($request->user()->role != 'admin' && $course->teacher_id != $request->user()->id) {
            return response()->json([
                'message' => 'Access denied'
            ], 403);
        }

        $sections = $course->sections()->with('lessons')->get();

        $files = [];

        foreach ($sections as $section) {
            foreach ($section->lessons as $lesson) {

                if ($lesson->video) {
                    $files[] = $lesson->video;
                }

                if ($lesson->file) {
                    $files[] = $lesson->file;
                }
            }
        }

        if ($course->cover_image) {
            $files[] = $course->cover_image;
        }

        DB::transaction(function () use ($sections, $course) {

            $sectionIds = $sections->pluck('id');

            Lesson::whereIn('section_id', $sectionIds)->delete();

            $course->sections()->delete();

            $course->enrollments()->delete();

            $course->delete();
        });

        foreach ($files as $file) {
            Storage::delete($file);
        }

        Cache::forget('courses');

        return response()->json([
            'message' => 'Course deleted successfully'
        ], 200);
    }
}
