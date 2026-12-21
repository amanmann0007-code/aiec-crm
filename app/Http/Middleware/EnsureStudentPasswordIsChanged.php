<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureStudentPasswordIsChanged
{
    /**
     * Force students off the default (DOB-based) password on first login.
     */
    public function handle(Request $request, Closure $next)
    {
        $student = Auth::guard('student')->user();

        if ($student && !$student->password_changed_at) {
            return redirect()->route('student.password.edit');
        }

        return $next($request);
    }
}
