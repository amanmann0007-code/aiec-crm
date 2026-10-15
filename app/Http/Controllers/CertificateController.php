<?php

namespace App\Http\Controllers;

use App\Models\Certificate;

class CertificateController extends Controller
{
    public function verify(string $certificateNumber)
    {
        $certificate = Certificate::where('certificate_number', $certificateNumber)->first();
        $signatureValid = $certificate ? $certificate->signatureIsValid() : false;

        return view('certificates.verify', compact('certificate', 'signatureValid'));
    }

    public function show(string $certificateNumber)
    {
        $certificate = Certificate::where('certificate_number', $certificateNumber)->firstOrFail();

        if (!$certificate->signatureIsValid()) {
            abort(404, 'Certificate signature is invalid.');
        }

        $verificationUrl = route('certificates.verify', $certificate->certificate_number);

        return view('certificates.show', compact('certificate', 'verificationUrl'));
    }
}
