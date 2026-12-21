<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentAuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('student')->check()) {
            return redirect()->route('student.dashboard');
        }

        return view('student.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'pid' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::guard('student')->attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['pid' => 'Invalid PID or password.'])->onlyInput('pid');
        }

        $request->session()->regenerate();

        $student = Auth::guard('student')->user();
        ActivityLogger::log(null, 'STUDENT_LOGIN', 'Student ' . $student->pid . ' logged in', $student->id);

        if (!$student->password_changed_at) {
            return redirect()->route('student.password.edit');
        }

        return redirect()->route('student.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::guard('student')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('student.login');
    }
}
