<?php

namespace App\Livewire;

use App\Models\DriveFile;
use App\Models\ShareLink;
use App\Services\FileStorageService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class PublicShare extends Component
{
    use WithPagination;

    #[Locked]
    public string $token;

    public string $password = '';

    #[Locked]
    public bool $unlocked = false;

    public function mount(string $token): void
    {
        $this->token = $token;
        $link = $this->link();

        if (! $link->password) {
            session()->put('share_access.'.$token, true);
            $this->unlocked = true;
        } else {
            $this->unlocked = session()->get('share_access.'.$token) === true;
        }
    }

    public function unlock(): void
    {
        $this->validate(['password' => ['required', 'string', 'max:255']]);
        $link = $this->link();
        abort_unless($link->password !== null, 404);
        $key = 'share-password:'.hash('sha256', $this->token.'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('password', 'Terlalu banyak percobaan. Coba lagi dalam satu menit.');
            return;
        }

        if (! Hash::check($this->password, $link->password)) {
            RateLimiter::hit($key, 60);
            $this->addError('password', 'Password berbagi tidak sesuai.');
            return;
        }

        RateLimiter::clear($key);
        session()->put('share_access.'.$this->token, true);
        $this->unlocked = true;
        $this->password = '';
    }

    private function link(): ShareLink
    {
        $link = ShareLink::query()->with(['folder', 'file'])->where('token', $this->token)->firstOrFail();
        abort_unless($link->isValid(), 404);
        abort_unless(($link->file_id === null) !== ($link->folder_id === null), 404);
        abort_if($link->file?->trashed() || $link->folder?->trashed(), 404);

        return $link;
    }

    public function render()
    {
        $link = $this->link();
        $authorized = $this->unlocked || ! $link->password;
        $files = collect();

        if ($authorized) {
            if ($link->file_id !== null) {
                $files = DriveFile::query()->where('user_id', $link->user_id)->whereKey($link->file_id)->paginate(48);
            } else {
                $folderIds = app(FileStorageService::class)->folderTreeIds($link->folder, $link->user, false);
                $files = DriveFile::query()
                    ->where('user_id', $link->user_id)
                    ->whereIn('folder_id', $folderIds)
                    ->orderBy('original_name')
                    ->paginate(48);
            }
        }

        return view('livewire.public-share', [
            'link' => $link,
            'files' => $files,
            'authorized' => $authorized,
        ])->layout('layouts.public');
    }
}
