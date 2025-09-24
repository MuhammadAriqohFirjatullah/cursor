<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\AuditLog;
use App\Jobs\ProcessDocumentJob;
use App\Services\DocumentEncryptionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Exception;

class DocumentController extends Controller
{
    private DocumentEncryptionService $encryptionService;

    public function __construct(DocumentEncryptionService $encryptionService)
    {
        $this->encryptionService = $encryptionService;
        $this->middleware('auth');
    }

    /**
     * Display a listing of documents.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Document::class);

        $query = Document::with('user')
            ->orderBy('created_at', 'desc');

        // Filter by user if not admin
        if (!auth()->user()->isAdmin()) {
            $query->where('user_id', auth()->id());
        }

        // Filter by sensitivity level
        if ($request->has('sensitivity_level')) {
            $query->where('sensitivity_level', $request->sensitivity_level);
        }

        // Filter by file type
        if ($request->has('file_type')) {
            $query->where('mime_type', 'like', $request->file_type . '%');
        }

        // Search by title or description
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $documents = $query->paginate(15);

        // Log the view action
        AuditLog::log(
            auth()->user(),
            'view',
            'document_list',
            null,
            ['filters' => $request->all()]
        );

        return response()->json($documents);
    }

    /**
     * Store a newly uploaded document.
     */
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Document::class);

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'file' => 'required|file|max:10240', // 10MB max
            'sensitivity_level' => 'required|in:public,internal,confidential,restricted',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $file = $request->file('file');
            $originalFilename = $file->getClientOriginalName();
            $mimeType = $file->getMimeType();
            $fileSize = $file->getSize();

            // Validate file type
            $allowedTypes = explode(',', config('app.document_allowed_types', 'pdf,docx,jpg,jpeg,png,csv'));
            $extension = strtolower($file->getClientOriginalExtension());
            
            if (!in_array($extension, $allowedTypes)) {
                return response()->json([
                    'message' => 'File type not allowed',
                    'allowed_types' => $allowedTypes
                ], 422);
            }

            // Generate unique filename
            $storedFilename = Document::generateUniqueFilename($originalFilename);
            $filePath = 'documents/' . date('Y/m/d') . '/' . $storedFilename;

            // Store the file
            $file->storeAs('documents/' . date('Y/m/d'), $storedFilename);

            // Create document record
            $document = Document::create([
                'title' => $request->title,
                'description' => $request->description,
                'original_filename' => $originalFilename,
                'stored_filename' => $storedFilename,
                'file_path' => $filePath,
                'mime_type' => $mimeType,
                'file_size' => $fileSize,
                'sensitivity_level' => $request->sensitivity_level,
                'user_id' => auth()->id(),
            ]);

            // Dispatch job to process the document
            ProcessDocumentJob::dispatch($document, true);

            // Log the upload action
            AuditLog::log(
                auth()->user(),
                'upload',
                'document',
                $document->id,
                [
                    'filename' => $originalFilename,
                    'file_size' => $fileSize,
                    'sensitivity_level' => $request->sensitivity_level
                ]
            );

            return response()->json([
                'message' => 'Document uploaded successfully',
                'document' => $document->load('user')
            ], 201);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Upload failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified document.
     */
    public function show(Document $document): JsonResponse
    {
        $this->authorize('view', $document);

        // Log the view action
        AuditLog::log(
            auth()->user(),
            'view',
            'document',
            $document->id,
            ['filename' => $document->original_filename]
        );

        return response()->json($document->load('user', 'versions'));
    }

    /**
     * Download the specified document.
     */
    public function download(Document $document): Response
    {
        $this->authorize('download', $document);

        try {
            $filePath = $document->getFilePath();
            
            if (!file_exists($filePath)) {
                return response()->json([
                    'message' => 'File not found'
                ], 404);
            }

            // If file is encrypted, decrypt it first
            if ($document->is_encrypted) {
                $tempPath = $this->encryptionService->createTemporaryDecryptedFile(
                    $document->file_path,
                    $document->metadata['encryption_iv'],
                    $document->metadata['encryption_tag']
                );

                $content = file_get_contents($tempPath);
                $this->encryptionService->cleanupTemporaryFile($tempPath);
            } else {
                $content = file_get_contents($filePath);
            }

            // Log the download action
            AuditLog::log(
                auth()->user(),
                'download',
                'document',
                $document->id,
                ['filename' => $document->original_filename]
            );

            return response($content)
                ->header('Content-Type', $document->mime_type)
                ->header('Content-Disposition', 'attachment; filename="' . $document->original_filename . '"')
                ->header('Content-Length', strlen($content));

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Download failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified document.
     */
    public function update(Request $request, Document $document): JsonResponse
    {
        $this->authorize('update', $document);

        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'sensitivity_level' => 'sometimes|required|in:public,internal,confidential,restricted',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $oldData = $document->toArray();
        $document->update($request->only(['title', 'description', 'sensitivity_level']));

        // Log the update action
        AuditLog::log(
            auth()->user(),
            'update',
            'document',
            $document->id,
            [
                'old_data' => $oldData,
                'new_data' => $document->toArray()
            ]
        );

        return response()->json([
            'message' => 'Document updated successfully',
            'document' => $document->load('user')
        ]);
    }

    /**
     * Remove the specified document.
     */
    public function destroy(Document $document): JsonResponse
    {
        $this->authorize('delete', $document);

        try {
            // Delete the file
            if (Storage::exists($document->file_path)) {
                Storage::delete($document->file_path);
            }

            // Delete associated versions
            foreach ($document->versions as $version) {
                if (Storage::exists($version->file_path)) {
                    Storage::delete($version->file_path);
                }
            }

            // Log the delete action
            AuditLog::log(
                auth()->user(),
                'delete',
                'document',
                $document->id,
                ['filename' => $document->original_filename]
            );

            $document->delete();

            return response()->json([
                'message' => 'Document deleted successfully'
            ]);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Delete failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get document statistics.
     */
    public function statistics(): JsonResponse
    {
        $this->authorize('viewAny', Document::class);

        $user = auth()->user();
        $query = Document::query();

        if (!$user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        $stats = [
            'total_documents' => $query->count(),
            'total_size' => $query->sum('file_size'),
            'by_sensitivity' => $query->groupBy('sensitivity_level')
                ->selectRaw('sensitivity_level, count(*) as count')
                ->pluck('count', 'sensitivity_level'),
            'by_type' => $query->groupBy('mime_type')
                ->selectRaw('mime_type, count(*) as count')
                ->pluck('count', 'mime_type'),
            'encrypted_count' => $query->where('is_encrypted', true)->count(),
            'processed_count' => $query->where('is_processed', true)->count(),
        ];

        return response()->json($stats);
    }
}
