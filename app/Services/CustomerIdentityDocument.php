<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Document;
use Illuminate\Http\UploadedFile;

class CustomerIdentityDocument
{
    public static function store(Customer $customer, UploadedFile $file, ?int $userId, string $label = 'Identity proof'): Document
    {
        $path = $file->store("customers/{$customer->id}/documents", 'local');
        try {
            return Document::create([
                'customer_id' => $customer->id,
                'uploaded_by' => $userId,
                'document_name' => $label . ' - ' . $file->getClientOriginalName(),
                'file_path' => $path,
                'storage_disk' => 'local',
                'category' => $label === 'Fee proof' ? 'fee' : 'identity',
            ]);
        } catch (\Throwable $exception) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($path);
            throw $exception;
        }
    }
}
