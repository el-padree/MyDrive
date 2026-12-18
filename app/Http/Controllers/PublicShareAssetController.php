<?php

namespace App\Http\Controllers;

use App\Models\DriveFile;
use App\Models\ShareLink;
use App\Services\FileStorageService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicShareAssetController extends Controller
{
    public function show(string $token, DriveFile $file, FileStorageService $storage): BinaryFileResponse
    {
        $this->authorizedLink($token, $file);
        $path = $storage->absolutePath($file->path, (int) $file->user_id);

        return response()->file($path, [
            'Content-Type' => in_array($file->media_type, ['image', 'video'], true) ? $file->mime_type : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function thumbnail(string $token, DriveFile $file, FileStorageService $storage): BinaryFileResponse
    {
        $this->authorizedLink($token, $file);
        abort_unless($file->thumbnail_path, 404);
        $path = $storage->absolutePath($file->thumbnail_path, (int) $file->user_id);

        return response()->file($path, [
            'Content-Type' => str_ends_with($path, '.webp') ? 'image/webp' : 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function download(string $token, DriveFile $file, FileStorageService $storage): BinaryFileResponse
    {
        $link = $this->authorizedLink($token, $file);
        $link->increment('download_count');

        return response()->download($storage->absolutePath($file->path, (int) $file->user_id), basename($file->original_name), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function authorizedLink(string $token, DriveFile $file): ShareLink
    {
        $link = ShareLink::query()->where('token', $token)->firstOrFail();
        abort_unless($link->isValid(), 404);
        abort_unless(session()->get('share_access.'.$token) === true, $link->password ? 403 : 404);
        abort_unless((int) $file->user_id === (int) $link->user_id && ! $file->trashed(), 404);

        if ($link->file_id !== null) {
            abort_unless((int) $link->file_id === (int) $file->id, 404);
        } else {
            abort_unless($link->folder_id !== null, 404);
            abort_unless($link->folder && ! $link->folder->trashed(), 404);
            $allowed = app(FileStorageService::class)->folderTreeIds($link->folder, $link->user, false);
            abort_unless(in_array((int) $file->folder_id, array_map('intval', $allowed), true), 404);
        }

        return $link;
    }
}
