<?php

namespace App\Livewire;

use App\Models\Folder;
use App\Services\FileStorageService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class UploadModal extends Component
{
    use WithFileUploads;

    public array $uploads = [];
    public ?int $folderId = null;
    public bool $open = false;

    public function save(FileStorageService $storage): void
    {
        $this->validate([
            'uploads' => ['required', 'array', 'min:1', 'max:50'],
            'uploads.*' => ['required', 'file', 'max:512000'],
        ]);

        $folder = $this->folderId === null
            ? null
            : Folder::ownedBy(Auth::user())->findOrFail($this->folderId);

        foreach ($this->uploads as $upload) {
            $storage->store($upload, Auth::user(), $folder);
        }

        $this->reset('uploads', 'open');
        $this->dispatch('toast', message: 'Upload selesai.');
        $this->dispatch('refresh-explorer');
    }

    public function render()
    {
        return view('livewire.upload-modal');
    }
}
