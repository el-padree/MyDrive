<?php

namespace App\Livewire;

use App\Models\DriveFile;
use App\Models\Folder;
use App\Services\FileStorageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Explorer extends Component
{
    use WithPagination;

    public ?int $folderId = null;
    public string $section = 'gallery';
    public string $viewMode = 'grid';
    public int $gridColumns = 3;
    public string $newFolderName = '';
    public ?int $renameFolderId = null;
    public string $renameFolderName = '';
    public ?int $renameFileId = null;
    public string $renameFileName = '';
    public ?int $movingFileId = null;
    public ?int $movingFolderId = null;
    public string $moveDestinationFolderId = '';
    public array $selectedFiles = [];
    public array $selectedFolders = [];

    #[Url(as: 'q')]
    public string $search = '';

    public function mount(?int $folder = null): void
    {
        $this->folderId = $folder;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setGridColumns(int $columns): void
    {
        abort_unless(in_array($columns, [3, 4, 5], true), 422);
        $this->gridColumns = $columns;
    }

    public function setSection(string $section): void
    {
        abort_unless(in_array($section, ['gallery', 'folders', 'starred'], true), 404);
        $this->section = $section;
        $this->folderId = null;
        $this->resetPage();
    }

    public function createFolder(): void
    {
        $data = $this->validate([
            'newFolderName' => ['required', 'string', 'max:255', 'not_regex:/[\/\\\\]/', 'not_regex:/[\x00-\x1F\x7F]/', 'not_in:.,..'],
        ]);

        if ($this->folderId !== null) {
            $this->currentFolder();
        }

        Folder::query()->create([
            'user_id' => Auth::id(),
            'parent_id' => $this->folderId,
            'name' => trim($data['newFolderName']),
        ]);

        $this->newFolderName = '';
        $this->dispatch('toast', message: 'Folder dibuat.');
    }

    public function renameFolder(int $folderId): void
    {
        $folder = Folder::ownedBy(Auth::user())->findOrFail($folderId);
        $data = $this->validate(['renameFolderName' => ['required', 'string', 'max:255', 'not_regex:/[\/\\\\]/', 'not_regex:/[\x00-\x1F\x7F]/', 'not_in:.,..']]);
        $folder->update(['name' => trim($data['renameFolderName'])]);
        $this->renameFolderId = null;
        $this->dispatch('toast', message: 'Nama folder diperbarui.');
    }

    public function beginRenameFolder(int $folderId): void
    {
        $folder = Folder::ownedBy(Auth::user())->findOrFail($folderId);
        $this->renameFolderId = $folder->id;
        $this->renameFolderName = $folder->name;
    }

    public function beginRenameFile(int $fileId): void
    {
        $file = DriveFile::ownedBy(Auth::user())->findOrFail($fileId);
        $this->renameFileId = $file->id;
        $this->renameFileName = $file->original_name;
    }

    public function renameFile(): void
    {
        $file = DriveFile::ownedBy(Auth::user())->findOrFail($this->renameFileId);
        $data = $this->validate([
            'renameFileName' => ['required', 'string', 'max:255', 'not_regex:/[\/\\\\]/', 'not_regex:/[\x00-\x1F\x7F]/', 'not_in:.,..'],
        ]);
        $file->update(['original_name' => trim($data['renameFileName'])]);
        $this->renameFileId = null;
        $this->dispatch('toast', message: 'Nama file diperbarui.');
    }

    public function toggleStarFile(int $fileId): void
    {
        $file = DriveFile::ownedBy(Auth::user())->findOrFail($fileId);
        $file->update(['is_starred' => ! $file->is_starred]);
    }

    public function toggleStarFolder(int $folderId): void
    {
        $folder = Folder::ownedBy(Auth::user())->findOrFail($folderId);
        $folder->update(['is_starred' => ! $folder->is_starred]);
    }

    public function deleteFile(int $fileId): void
    {
        DriveFile::ownedBy(Auth::user())->findOrFail($fileId)->delete();
    }

    public function deleteFolder(int $folderId): void
    {
        $folder = Folder::ownedBy(Auth::user())->findOrFail($folderId);
        $ids = app(FileStorageService::class)->folderTreeIds($folder, Auth::user());

        DB::transaction(function () use ($ids): void {
            DriveFile::query()->where('user_id', Auth::id())->whereIn('folder_id', $ids)->delete();
            Folder::query()->where('user_id', Auth::id())->whereIn('id', $ids)->delete();
        });
    }

    public function moveFile(int $fileId, ?int $destinationFolderId): void
    {
        $file = DriveFile::ownedBy(Auth::user())->findOrFail($fileId);
        $folder = $destinationFolderId === null
            ? null
            : Folder::ownedBy(Auth::user())->findOrFail($destinationFolderId);
        $file->update(['folder_id' => $folder?->id]);
    }

    public function beginMoveFile(int $fileId): void
    {
        $file = DriveFile::ownedBy(Auth::user())->findOrFail($fileId);
        $this->movingFileId = $file->id;
        $this->movingFolderId = null;
        $this->moveDestinationFolderId = '';
    }

    public function beginMoveFolder(int $folderId): void
    {
        $folder = Folder::ownedBy(Auth::user())->findOrFail($folderId);
        $this->movingFolderId = $folder->id;
        $this->movingFileId = null;
        $this->moveDestinationFolderId = '';
    }

    public function saveMove(): void
    {
        $destinationId = $this->moveDestinationFolderId === '' ? null : (int) $this->moveDestinationFolderId;

        if ($this->movingFileId !== null) {
            $this->moveFile($this->movingFileId, $destinationId);
        } elseif ($this->movingFolderId !== null) {
            $this->moveFolder($this->movingFolderId, $destinationId);
        } else {
            abort(422);
        }

        $this->movingFileId = null;
        $this->movingFolderId = null;
        $this->dispatch('toast', message: 'Item dipindahkan.');
    }

    public function moveFolder(int $folderId, ?int $destinationFolderId): void
    {
        $folder = Folder::ownedBy(Auth::user())->findOrFail($folderId);
        $destination = $destinationFolderId === null
            ? null
            : Folder::ownedBy(Auth::user())->findOrFail($destinationFolderId);

        if ($destination) {
            $descendants = app(FileStorageService::class)->folderTreeIds($folder, Auth::user());
            abort_if(in_array((int) $destination->id, array_map('intval', $descendants), true), 422, 'A folder cannot be moved inside itself.');
        }

        $folder->update(['parent_id' => $destination?->id]);
    }

    public function deleteSelected(): void
    {
        DriveFile::ownedBy(Auth::user())->whereIn('id', $this->selectedFiles)->delete();

        if ($this->selectedFolders !== []) {
            $folders = Folder::ownedBy(Auth::user())->whereIn('id', $this->selectedFolders)->get();
            $coveredFolderIds = [];
            $storage = app(FileStorageService::class);
            foreach ($folders as $folder) {
                if (isset($coveredFolderIds[$folder->id])) {
                    continue;
                }

                foreach ($storage->folderTreeIds($folder, Auth::user()) as $descendantId) {
                    $coveredFolderIds[$descendantId] = true;
                }
                $this->deleteFolder($folder->id);
            }
        }

        $this->selectedFiles = [];
        $this->selectedFolders = [];
    }

    public function openShareForFile(int $fileId): void
    {
        DriveFile::ownedBy(Auth::user())->findOrFail($fileId);
        $this->dispatch('open-share-modal', fileId: $fileId);
    }

    public function openShareForFolder(int $folderId): void
    {
        Folder::ownedBy(Auth::user())->findOrFail($folderId);
        $this->dispatch('open-share-modal', folderId: $folderId);
    }

    public function currentFolder(): ?Folder
    {
        if ($this->folderId === null) {
            return null;
        }

        return Folder::ownedBy(Auth::user())->findOrFail($this->folderId);
    }

    private function breadcrumbs(?Folder $folder, Collection $foldersById): array
    {
        $items = [];
        while ($folder !== null) {
            array_unshift($items, $folder);
            if ($folder->parent_id === null) {
                break;
            }

            $parentId = $folder->parent_id;
            $folder = $foldersById->get($parentId);
            if ($folder === null) {
                $folder = Folder::withTrashed()->find($parentId);
                if ($folder && $folder->user_id !== Auth::id()) {
                    abort(404);
                }
            }
        }

        return $items;
    }

    public function render()
    {
        $user = Auth::user();
        $folder = $this->currentFolder();
        $fileQuery = DriveFile::query()->where('user_id', $user->id);

        if ($this->section === 'folders') {
            $fileQuery->whereRaw('1 = 0');
        } elseif ($this->section === 'starred') {
            $fileQuery->where('is_starred', true);
        } elseif ($folder) {
            $fileQuery->where('folder_id', $folder->id);
        } else {
            $fileQuery->whereNull('folder_id');
        }

        if (trim($this->search) !== '') {
            $fileQuery->where('original_name', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($this->search)).'%');
        }

        $files = $fileQuery->latest()->paginate(48);
        $folders = Folder::query()
            ->where('user_id', $user->id)
            ->when($this->section === 'starred', fn (Builder $query) => $query->where('is_starred', true))
            ->when($this->section === 'gallery', fn (Builder $query) => $query->where('parent_id', $folder?->id))
            ->when(trim($this->search) !== '', fn (Builder $query) => $query->where('name', 'like', '%'.trim($this->search).'%'))
            ->orderBy('name')
            ->get();

        $lightboxItems = $files->getCollection()
            ->whereIn('media_type', ['image', 'video'])
            ->values()
            ->map(fn (DriveFile $file): array => [
                'name' => $file->original_name,
                'id' => $file->id,
                'type' => $file->media_type,
                'src' => route('files.show', $file),
                'download' => route('files.download', $file),
                'size' => $file->size_bytes,
                'width' => $file->width,
                'height' => $file->height,
                'date' => $file->created_at->format('d M Y'),
            ])->all();

        $allFolderRows = Folder::withTrashed()
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name', 'deleted_at']);
        $allFolders = $allFolderRows->whereNull('deleted_at')->values();
        $foldersById = $allFolderRows->keyBy('id');
        $gridColumnsClass = match ($this->gridColumns) {
            3 => 'grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-3',
            4 => 'grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4',
            5 => 'grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-5',
            default => abort(422),
        };
        $capacity = app(FileStorageService::class)->diskCapacity();

        return view('livewire.explorer', [
            'folder' => $folder,
            'breadcrumbs' => $this->breadcrumbs($folder, $foldersById),
            'files' => $files,
            'folders' => $folders,
            'gridColumnsClass' => $gridColumnsClass,
            'allFolders' => $allFolders,
            'lightboxItems' => $lightboxItems,
            'storageUsed' => $capacity['used'],
            'storageFree' => $capacity['free'],
            'storageTotal' => $capacity['total'],
        ]);
    }
}
