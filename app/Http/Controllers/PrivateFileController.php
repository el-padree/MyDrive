<?php

namespace App\Http\Controllers;

use App\Models\DriveFile;
use App\Models\Folder;
use App\Services\FileStorageService;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PrivateFileController extends Controller
{
    public function show(DriveFile $file, FileStorageService $storage): BinaryFileResponse
    {
        abort_unless((int) $file->user_id === (int) Auth::id() && ! $file->trashed(), 404);
        $path = $storage->absolutePath($file->path, (int) $file->user_id);

        return response()->file($path, [
            'Content-Type' => in_array($file->media_type, ['image', 'video'], true) ? $file->mime_type : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function thumbnail(DriveFile $file, FileStorageService $storage): BinaryFileResponse
    {
        abort_unless((int) $file->user_id === (int) Auth::id() && ! $file->trashed() && $file->thumbnail_path, 404);
        $path = $storage->absolutePath($file->thumbnail_path, (int) $file->user_id);
        $mime = str_ends_with($path, '.webp') ? 'image/webp' : 'image/jpeg';

        return response()->file($path, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function download(DriveFile $file, FileStorageService $storage): BinaryFileResponse
    {
        abort_unless((int) $file->user_id === (int) Auth::id() && ! $file->trashed(), 404);

        return response()->download($storage->absolutePath($file->path, (int) $file->user_id), basename($file->original_name), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function archive(Folder $folder, FileStorageService $storage): BinaryFileResponse
    {
        abort_unless((int) $folder->user_id === (int) Auth::id() && ! $folder->trashed(), 404);
        $path = $storage->archiveFolder($folder, $folder->user);

        return response()->download($path, $folder->name.'.zip', [
            'Content-Type' => 'application/zip',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend(true);
    }
}
