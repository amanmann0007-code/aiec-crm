<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\ActivityLogger;
use App\Services\StudentTimelineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class StudentPortalController extends Controller
{
    public function index()
    {
        $student = $this->student();
        $student->load([
            'fees' => fn ($query) => $query->orderBy('created_at'),
            'discountCodeRecord',
            'certificate',
            'remarks.user',
        ]);

        $timeline = StudentTimelineService::for($student);

        return view('student.dashboard', compact('student', 'timeline'));
    }

    public function showPassword()
    {
        return view('student.password', ['student' => $this->student()]);
    }

    public function updatePassword(Request $request)
    {
        $student = $this->student();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (!Hash::check($validated['current_password'], $student->getAuthPassword())) {
            return back()->withErrors(['current_password' => 'The current password is incorrect.']);
        }

        $student->password = Hash::make($validated['password']);
        $student->password_changed_at = now();
        $student->save();

        ActivityLogger::log(
            null,
            'STUDENT_PASSWORD_CHANGED',
            'Student ' . $student->pid . ' changed their password',
            $student->id
        );

        return redirect()->route('student.dashboard')->with('success', 'Password changed successfully.');
    }

    private function student(): Customer
    {
        return Auth::guard('student')->user();
    }
}
