<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFileUploadRequest;
use App\Http\Resources\FileUploadResource;
use App\Jobs\ProcessCsvFile;
use App\Models\FileUpload;
use Illuminate\Http\Request;

class FileUploadController extends Controller
{
    /**
     * Display a listing of file uploads
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 15);
        $uploads = FileUpload::orderBy('created_at', 'desc')->paginate($perPage);
        return FileUploadResource::collection($uploads);
    }

    /**
     * Store a newly uploaded file
     */
    public function store(StoreFileUploadRequest $request)
    {

        $file = $request->file('file');
        $original = basename($file->getClientOriginalName());
        if ($original === '' || $original === '.' || $original === '..') {
            $original = 'upload.csv';
        }
        $filename = time() . '_' . $original;
        
        // Store file
        $file->storeAs('uploads', $filename);

        // Calculate file hash for idempotency
        $fileHash = hash_file('sha256', $file->getRealPath());

        // Check if file with same hash already exists (idempotency check)
        $existingUpload = FileUpload::where('file_hash', $fileHash)->first();
        
        if ($existingUpload) {
            // Return existing upload
            return new FileUploadResource($existingUpload);
        }

        // Create new file upload record
        $fileUpload = FileUpload::create([
            'filename' => $filename,
            'file_hash' => $fileHash,
            'status' => 'pending',
        ]);

        // Dispatch job to process CSV
        ProcessCsvFile::dispatch($fileUpload);

        return new FileUploadResource($fileUpload);
    }

    /**
     * Display the specified file upload
     */
    public function show($id)
    {
        $fileUpload = FileUpload::findOrFail($id);
        return new FileUploadResource($fileUpload);
    }
}
