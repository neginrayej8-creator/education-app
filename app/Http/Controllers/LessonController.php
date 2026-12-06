<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LessonController extends Controller
{
    public function index(Section $section)
    {
        $lesson = $section->lessons()->get();

        return response()->json($lesson);
    }

    public function store(Request $request, Section $section)
    {

        $request->validate([
            'title' => 'required|string|min:4',
            'description' => 'nullable|string',
            'video' => 'nullable|file|mimes:mp4,mov,avi,mkv,webm|max:50000',
            'file' => 'nullable|file|mimes:pdf,doc,docx,zip|max:10000',
            'order' => 'required|integer|min:1'
        ]);

        if ($request->user()->role != 'admin' && $section->course->teacher_id != $request->user()->id) {
            return response()->json([
                'message' => 'Access denied'
            ], 403);
        }

        $videoPath = null;
        if ($request->hasFile('video')) {
            $videoPath = $request->file('video')->store('videos');
        }

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('files');
        }

        $lesson = $section->lessons()->create([
            'title' => $request->title,
            'description' => $request->description,
            'video' => $videoPath,
            'file' => $filePath,
            'order' => $request->order
        ]);

        return response()->json($lesson, 201);
    }

    public function update(Request $request, Lesson $lesson)
    {
        $request->validate([
            'title' => 'sometimes|required|string|min:4',
            'description' => 'sometimes|nullable|string',
            'video' => 'sometimes|nullable|file|mimes:mp4,mov,avi,mkv,webm|max:50000',
            'file' => 'sometimes|nullable|file|mimes:pdf,doc,docx,zip|max:10000',
            'order' => 'sometimes|required|integer|min:1'
        ]);



        if ($request->user()->role != 'admin' && $lesson->section->course->teacher_id != $request->user()->id) {
            return response()->json([
                'message' => 'Access denied'
            ], 403);
        }

        $videoPath = $lesson->video;
        if ($request->hasFile('video')) {
            if ($lesson->video) {
                Storage::delete($lesson->video);
            }
            $videoPath = $request->file('video')->store('videos');
        }

        $filePath = $lesson->file;
        if ($request->hasFile('file')) {
            if ($lesson->file) {
                Storage::delete($lesson->file);
            }
            $filePath = $request->file('file')->store('files');
        }

        $lesson->update([
            'title' => $request->title ?? $lesson->title,
            'description' => $request->has('description') ? $request->description : $lesson->description,
            'video' => $request->hasFile('video')  ? $videoPath : $lesson->video,
            'file' => $request->hasFile('file')  ? $filePath : $lesson->file,
            'order' => $request->order ?? $lesson->order
        ]);

        return response()->json($lesson, 200);
    }

    public function destroy(Request $request, Lesson $lesson)
    {
        if ($request->user()->role != 'admin' && $lesson->section->course->teacher_id != $request->user()->id) {
            return response()->json([
                'message' => 'Access denied'
            ], 403);
        }

        if ($lesson->video) {
            Storage::delete($lesson->video);
        }

        if ($lesson->file) {
            Storage::delete($lesson->file);
        }

        $lesson->delete();

        return response()->json([
            'message' => 'Lesson deleted successfully'
        ], 200);
    }
}
