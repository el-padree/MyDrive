<?php

namespace App\Livewire;

use App\Models\DriveFile;
use App\Models\Folder;
use App\Services\FileStorageService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class Trash extends Component
{
    use WithPagination;

    public function restoreFile(int $fileId): void
    {
        DriveFile::onlyTrashed()->where('user_id', Auth::id())->findOrFail($fileId)->restore();
    }

    public function permanentlyDeleteFile(int $fileId, FileStorageService $storage): void
    {
        $file = DriveFile::onlyTrashed()->where('user_id', Auth::id())->findOrFail($fileId);
        $storage->deletePhysical($file);
        $file->forceDelete();
    }

    public function restoreFolder(int $folderId, FileStorageService $storage): void
    {
        $folder = Folder::onlyTrashed()->where('user_id', Auth::id())->findOrFail($folderId);
        $ids = $storage->folderTreeIds($folder, Auth::user());

        DB::transaction(function () use ($ids): void {
            Folder::withTrashed()->where('user_id', Auth::id())->whereIn('id', $ids)->restore();
            DriveFile::withTrashed()->where('user_id', Auth::id())->whereIn('folder_id', $ids)->restore();
        });
    }

    public function permanentlyDeleteFolder(int $folderId, FileStorageService $storage): void
    {
        $folder = Folder::onlyTrashed()->where('user_id', Auth::id())->findOrFail($folderId);
        $storage->deleteFolderPhysical($folder, Auth::user());
    }

    public function emptyTrash(FileStorageService $storage): void
    {
        $user = Auth::user();
        $fileRows = DriveFile::onlyTrashed()->where('user_id', $user->id)->get();
        foreach ($fileRows as $file) {
            $storage->deletePhysical($file);
            $file->forceDelete();
        }

        $trashedFolders = Folder::onlyTrashed()->where('user_id', $user->id)->get();
        foreach ($trashedFolders as $folder) {
            $storage->deleteFolderPhysical($folder, $user);
        }
    }

    public function render()
    {
        $userId = Auth::id();

        return view('livewire.trash', [
            'files' => DriveFile::onlyTrashed()->where('user_id', $userId)->latest('deleted_at')->paginate(30, ['*'], 'filesPage'),
            'folders' => Folder::onlyTrashed()->where('user_id', $userId)->latest('deleted_at')->paginate(30, ['*'], 'foldersPage'),
        ]);
    }
}
