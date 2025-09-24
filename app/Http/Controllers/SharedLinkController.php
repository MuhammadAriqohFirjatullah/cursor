<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\SharedLink;
use App\Models\AuditLog;
use App\Services\DocumentEncryptionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Exception;

class SharedLinkController extends Controller
{
    private DocumentEncryptionService $encryptionService;

    public function __construct(DocumentEncryptionService $encryptionService)
    {
        $this->encryptionService = $encryptionService;
        $this->middleware('auth');
    }

    /**
     * Create a shared link for a document.
     */
    public function store(Request $request, Document $document): JsonResponse
    {
        $this->authorize('share', $document);

        $validator = Validator::make($request->all(), [
            'password' => 'nullable|string|min:6',
            'max_downloads' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date|after:now',
            'permissions' => 'nullable|array',
            'permissions.*' => 'in:view,download',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $sharedLink = SharedLink::create([
            'token' => SharedLink::generateUniqueToken(),
            'document_id' => $document->id,
            'created_by' => auth()->id(),
            'password' => $request->password ? hash('sha256', $request->password) : null,
            'max_downloads' => $request->max_downloads,
            'expires_at' => $request->expires_at,
            'permissions' => $request->permissions ?? ['view', 'download'],
        ]);

        // Log the share action
        AuditLog::log(
            auth()->user(),
            'share',
            'shared_link',
            $sharedLink->id,
            [
                'document_id' => $document->id,
                'expires_at' => $request->expires_at,
                'max_downloads' => $request->max_downloads
            ]
        );

        return response()->json([
            'message' => 'Shared link created successfully',
            'shared_link' => $sharedLink,
            'url' => $sharedLink->getUrl()
        ], 201);
    }

    /**
     * Access a shared document via token.
     */
    public function access(Request $request, string $token): JsonResponse
    {
        $sharedLink = SharedLink::where('token', $token)->first();

        if (!$sharedLink) {
            return response()->json([
                'message' => 'Shared link not found'
            ], 404);
        }

        if (!$sharedLink->isValid()) {
            return response()->json([
                'message' => 'Shared link is expired or has reached download limit'
            ], 410);
        }

        // Check password if required
        if ($sharedLink->requiresPassword()) {
            $password = $request->header('X-Shared-Password');
            if (!$password || !$sharedLink->verifyPassword($password)) {
                return response()->json([
                    'message' => 'Password required',
                    'requires_password' => true
                ], 401);
            }
        }

        $document = $sharedLink->document;

        // Log the access
        AuditLog::log(
            null, // Anonymous access
            'view',
            'shared_document',
            $document->id,
            [
                'shared_link_id' => $sharedLink->id,
                'token' => $token,
                'ip_address' => $request->ip()
            ]
        );

        return response()->json([
            'document' => $document,
            'shared_link' => [
                'expires_at' => $sharedLink->expires_at,
                'remaining_downloads' => $sharedLink->getRemainingDownloads(),
                'permissions' => $sharedLink->permissions
            ]
        ]);
    }

    /**
     * Download a shared document.
     */
    public function download(Request $request, string $token): Response
    {
        $sharedLink = SharedLink::where('token', $token)->first();

        if (!$sharedLink) {
            return response()->json([
                'message' => 'Shared link not found'
            ], 404);
        }

        if (!$sharedLink->isValid()) {
            return response()->json([
                'message' => 'Shared link is expired or has reached download limit'
            ], 410);
        }

        if (!$sharedLink->hasPermission('download')) {
            return response()->json([
                'message' => 'Download not allowed for this shared link'
            ], 403);
        }

        // Check password if required
        if ($sharedLink->requiresPassword()) {
            $password = $request->header('X-Shared-Password');
            if (!$password || !$sharedLink->verifyPassword($password)) {
                return response()->json([
                    'message' => 'Password required',
                    'requires_password' => true
                ], 401);
            }
        }

        $document = $sharedLink->document;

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

            // Increment download count
            $sharedLink->incrementDownloadCount();

            // Log the download
            AuditLog::log(
                null, // Anonymous access
                'download',
                'shared_document',
                $document->id,
                [
                    'shared_link_id' => $sharedLink->id,
                    'token' => $token,
                    'ip_address' => $request->ip()
                ]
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
     * List shared links created by the user.
     */
    public function index(Request $request): JsonResponse
    {
        $query = SharedLink::with('document')
            ->where('created_by', auth()->id())
            ->orderBy('created_at', 'desc');

        if ($request->has('document_id')) {
            $query->where('document_id', $request->document_id);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $sharedLinks = $query->paginate(15);

        return response()->json($sharedLinks);
    }

    /**
     * Show a specific shared link.
     */
    public function show(SharedLink $sharedLink): JsonResponse
    {
        if ($sharedLink->created_by !== auth()->id() && !auth()->user()->isAdmin()) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        return response()->json($sharedLink->load('document', 'creator'));
    }

    /**
     * Update a shared link.
     */
    public function update(Request $request, SharedLink $sharedLink): JsonResponse
    {
        if ($sharedLink->created_by !== auth()->id() && !auth()->user()->isAdmin()) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'password' => 'nullable|string|min:6',
            'max_downloads' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date|after:now',
            'is_active' => 'nullable|boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => 'in:view,download',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $oldData = $sharedLink->toArray();
        
        $sharedLink->update($request->only([
            'password',
            'max_downloads',
            'expires_at',
            'is_active',
            'permissions'
        ]));

        // Log the update
        AuditLog::log(
            auth()->user(),
            'update',
            'shared_link',
            $sharedLink->id,
            [
                'old_data' => $oldData,
                'new_data' => $sharedLink->toArray()
            ]
        );

        return response()->json([
            'message' => 'Shared link updated successfully',
            'shared_link' => $sharedLink
        ]);
    }

    /**
     * Delete a shared link.
     */
    public function destroy(SharedLink $sharedLink): JsonResponse
    {
        if ($sharedLink->created_by !== auth()->id() && !auth()->user()->isAdmin()) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        // Log the deletion
        AuditLog::log(
            auth()->user(),
            'delete',
            'shared_link',
            $sharedLink->id,
            ['token' => $sharedLink->token]
        );

        $sharedLink->delete();

        return response()->json([
            'message' => 'Shared link deleted successfully'
        ]);
    }
}
