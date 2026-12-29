<?php

namespace App\Http\Controllers;

use App\Models\UserDocument;
use App\Models\UserLetter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MyProfileController extends Controller
{
    public function show()
    {
        $user = Auth::user()->load(['documents.uploader', 'letters']);

        return view('my-profile', [
            'profileUser' => $user,
        ]);
    }

    public function showLetter(UserLetter $letter)
    {
        abort_unless($letter->user_id === Auth::id(), 403);

        if (!$letter->file_path || !Storage::disk('public')->exists($letter->file_path)) {
            abort(404, 'Generated PDF not found.');
        }

        return Storage::disk('public')->response($letter->file_path, $letter->reference_number . '.pdf');
    }

    public function showDocument(UserDocument $document)
    {
        abort_unless($document->user_id === Auth::id(), 403);

        if (!Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'Document file not found.');
        }

        return Storage::disk('public')->response($document->file_path, $document->original_name);
    }
}
