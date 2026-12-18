<?php

namespace App\Livewire;

use App\Models\DriveFile;
use App\Models\Folder;
use App\Models\ShareLink;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;

class ShareModal extends Component
{
    public bool $open = false;
    public ?int $fileId = null;
    public ?int $folderId = null;
    public string $password = '';
    public string $expiresAt = '';

    public function showShareModal(?int $fileId = null, ?int $folderId = null): void
    {
        abort_unless(($fileId === null) !== ($folderId === null), 422);

        if ($fileId !== null) {
            DriveFile::ownedBy(Auth::user())->findOrFail($fileId);
        } else {
            Folder::ownedBy(Auth::user())->findOrFail($folderId);
        }

        $this->fileId = $fileId;
        $this->folderId = $folderId;
        $this->open = true;
    }

    public function createLink(): void
    {
        $data = $this->validate([
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
            'expiresAt' => ['nullable', 'date', 'after:now'],
        ]);

        abort_unless(($this->fileId === null) !== ($this->folderId === null), 422);
        if ($this->fileId !== null) {
            DriveFile::ownedBy(Auth::user())->findOrFail($this->fileId);
        } else {
            Folder::ownedBy(Auth::user())->findOrFail($this->folderId);
        }

        ShareLink::query()->create([
            'user_id' => Auth::id(),
            'file_id' => $this->fileId,
            'folder_id' => $this->folderId,
            'token' => Str::random(64),
            'password' => $data['password'] ?: null,
            'expires_at' => $data['expiresAt'] ?: null,
        ]);

        $this->reset('password', 'expiresAt');
        $this->dispatch('toast', message: 'Link berbagi dibuat.');
    }

    public function revoke(int $linkId): void
    {
        ShareLink::query()->where('user_id', Auth::id())->findOrFail($linkId)->delete();
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function render()
    {
        if (! $this->open || (($this->fileId === null) === ($this->folderId === null))) {
            return view('livewire.share-modal', ['links' => collect()]);
        }

        $links = ShareLink::query()
            ->where('user_id', Auth::id())
            ->when($this->fileId, fn ($query) => $query->where('file_id', $this->fileId))
            ->when($this->folderId, fn ($query) => $query->where('folder_id', $this->folderId))
            ->latest()
            ->get();

        return view('livewire.share-modal', ['links' => $links]);
    }
}
