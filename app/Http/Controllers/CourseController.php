<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class CourseController extends Controller
{
    public function index()
    {
        $courses = Course::all();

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

        return response()->json($course, 200);
    }
    public function destroy(Request $request, Course $course)
    {
        if ($request->user()->role != 'admin' && $course->teacher_id != $request->user()->id) {
            return response()->json([
                'message' => 'Access denied'
            ], 403);
        }

        $sections = $course->sections;

        foreach ($sections as $section) {

            $lessons = $section->lessons;

            foreach ($lessons as $lesson) {

                if ($lesson->video) {
                    Storage::delete($lesson->video);
                }

                if ($lesson->file) {
                    Storage::delete($lesson->file);
                }

                $lesson->delete();
            }

            $section->delete();
        }

        $course->enrollments()->delete();

        if ($course->cover_image) {
            Storage::delete($course->cover_image);
        }

        $course->delete();

        return response()->json([
            'message' => 'Course deleted successfully'
        ], 200);
    }
}
