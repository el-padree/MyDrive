<?php

namespace App\Services;

use App\Models\DriveFile;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class FileStorageService
{
    public function __construct(private readonly ThumbnailService $thumbnails)
    {
    }

    public function store(UploadedFile $upload, User $user, ?Folder $folder = null): DriveFile
    {
        if ($folder && ($folder->user_id !== $user->id || $folder->trashed())) {
            throw new RuntimeException('The destination folder is not available.');
        }

        $mime = $upload->getMimeType() ?: 'application/octet-stream';
        $extension = $this->extensionFor($mime);
        $storedName = Str::uuid()->toString().'.'.$extension;
        $directory = 'users/'.$user->id;
        $path = $upload->storeAs($directory, $storedName, 'private');

        if (! $path) {
            throw new RuntimeException('The uploaded file could not be stored.');
        }

        $thumbnailPath = null;
        $width = null;
        $height = null;

        try {
            $mediaType = $this->mediaType($mime);
            if ($mediaType === 'image' && in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                $thumbnailExtension = function_exists('imagewebp') ? 'webp' : 'jpg';
                $thumbnailPath = $directory.'/thumbs/'.Str::uuid()->toString().'.'.$thumbnailExtension;
                $thumbnailDirectory = dirname(Storage::disk('private')->path($thumbnailPath));
                if (! is_dir($thumbnailDirectory) && ! mkdir($thumbnailDirectory, 0750, true) && ! is_dir($thumbnailDirectory)) {
                    throw new RuntimeException('The private thumbnail directory could not be created.');
                }
                $result = $this->thumbnails->create(
                    Storage::disk('private')->path($path),
                    Storage::disk('private')->path($thumbnailPath),
                );
                $width = $result['width'];
                $height = $result['height'];
            }

            $originalName = mb_substr(
                trim((string) preg_replace('/[\x00-\x1F\x7F]/', '', basename(str_replace('\\', '/', $upload->getClientOriginalName())))),
                0,
                255,
            );

            return DB::transaction(fn (): DriveFile => DriveFile::query()->create([
                'user_id' => $user->id,
                'folder_id' => $folder?->id,
                'original_name' => $originalName !== '' ? $originalName : 'file',
                'stored_name' => $storedName,
                'path' => $path,
                'thumbnail_path' => $thumbnailPath,
                'mime_type' => $mime,
                'media_type' => $mediaType,
                'width' => $width,
                'height' => $height,
                'size_bytes' => $upload->getSize() ?: Storage::disk('private')->size($path),
            ]));
        } catch (\Throwable $exception) {
            $this->deleteIfPresent(array_filter([$path, $thumbnailPath]));
            throw $exception;
        }
    }

    public function deletePhysical(DriveFile $file): void
    {
        $this->deleteIfPresent(array_filter([$file->path, $file->thumbnail_path]));
    }

    public function diskCapacity(): array
    {
        $path = Storage::disk('private')->path('');
        if (! is_dir($path)) {
            throw new RuntimeException('The private storage directory is not available.');
        }

        return Cache::remember('drive.disk-capacity.'.sha1($path), now()->addSeconds(15), function () use ($path): array {
            $free = disk_free_space($path);
            $total = disk_total_space($path);
            if ($free === false || $total === false) {
                throw new RuntimeException('The storage filesystem capacity could not be read.');
            }

            return [
                'free' => $free,
                'total' => $total,
                'used' => max(0, $total - $free),
            ];
        });
    }

    public function deleteFolderPhysical(Folder $folder, User $user): void
    {
        $folderIds = $this->folderTreeIds($folder, $user);
        $files = DriveFile::withTrashed()->where('user_id', $user->id)->whereIn('folder_id', $folderIds)->get();
        foreach ($files as $file) {
            $this->deletePhysical($file);
            $file->forceDelete();
        }

        Folder::withTrashed()->where('user_id', $user->id)->whereIn('id', $folderIds)->forceDelete();
    }

    public function archiveFolder(Folder $folder, User $user): string
    {
        $folderIds = $this->folderTreeIds($folder, $user, false);
        $folderMap = Folder::withTrashed()
            ->where('user_id', $user->id)
            ->whereIn('id', $folderIds)
            ->get(['id', 'parent_id', 'name'])
            ->keyBy('id');
        $files = DriveFile::query()
            ->where('user_id', $user->id)
            ->whereIn('folder_id', $folderIds)
            ->orderBy('id')
            ->get();

        $archivePath = storage_path('app/private/archives/'.Str::uuid().'.zip');
        if (! is_dir(dirname($archivePath)) && ! mkdir(dirname($archivePath), 0700, true) && ! is_dir(dirname($archivePath))) {
            throw new RuntimeException('The private archive directory could not be created.');
        }

        $zip = new ZipArchive();
        if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('The folder archive could not be created.');
        }

        $usedNames = [];
        try {
            foreach ($files as $file) {
                $absolutePath = $this->absolutePath($file->path, (int) $user->id);
                if (! is_file($absolutePath)) {
                    throw new RuntimeException('A file in this folder is missing from private storage.');
                }

                $parts = [$this->safeArchiveSegment(basename(str_replace('\\', '/', $file->original_name)))];
                $parent = $folderMap->get($file->folder_id);
                while ($parent !== null && (int) $parent->id !== (int) $folder->id) {
                    array_unshift($parts, $this->safeArchiveSegment($parent->name));
                    $parent = $folderMap->get($parent->parent_id);
                }
                if ($parent === null) {
                    throw new RuntimeException('A file in this folder has an invalid folder relationship.');
                }

                $relativeName = implode('/', $parts);
                $baseName = $relativeName;
                $suffix = 1;
                while (isset($usedNames[$relativeName])) {
                    $suffix++;
                    $extension = pathinfo($baseName, PATHINFO_EXTENSION);
                    $stem = $extension === '' ? $baseName : substr($baseName, 0, -strlen($extension) - 1);
                    $relativeName = $stem.' ('.$suffix.')'.($extension === '' ? '' : '.'.$extension);
                }
                $usedNames[$relativeName] = true;

                if (! $zip->addFile($absolutePath, $relativeName)) {
                    throw new RuntimeException('A file could not be added to the folder archive.');
                }
            }
        } catch (\Throwable $exception) {
            if (! $zip->close()) {
                throw new RuntimeException('The incomplete folder archive could not be closed.', 0, $exception);
            }
            if (is_file($archivePath) && ! unlink($archivePath)) {
                throw new RuntimeException('The incomplete folder archive could not be removed.', 0, $exception);
            }
            throw $exception;
        }

        if (! $zip->close()) {
            if (is_file($archivePath) && ! unlink($archivePath)) {
                throw new RuntimeException('The incomplete folder archive could not be removed.');
            }
            throw new RuntimeException('The folder archive could not be finalized.');
        }

        return $archivePath;
    }

    public function absolutePath(string $relativePath, ?int $userId = null): string
    {
        if (! preg_match('#\Ausers/[0-9]+/[a-f0-9-]+\.[a-z0-9]+\z#i', $relativePath)
            && ! preg_match('#\Ausers/[0-9]+/thumbs/[a-f0-9-]+\.[a-z0-9]+\z#i', $relativePath)) {
            throw new RuntimeException('The stored file path is invalid.');
        }
        if ($userId !== null && ! str_starts_with($relativePath, 'users/'.$userId.'/')) {
            throw new RuntimeException('The stored file does not belong to this owner.');
        }

        $root = realpath(Storage::disk('private')->path(''));
        $absolute = Storage::disk('private')->path($relativePath);
        $resolved = realpath($absolute);

        if ($root === false || $resolved === false || ! str_starts_with($resolved, $root.DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('The stored file is not available in private storage.');
        }

        return $resolved;
    }

    public function folderTreeIds(Folder $root, User $user, bool $includeTrashed = true): array
    {
        $query = Folder::withTrashed()->where('user_id', $user->id);
        if (! $includeTrashed) {
            $query->whereNull('deleted_at');
        }
        $folders = $query->get(['id', 'parent_id']);
        $children = $folders->groupBy('parent_id');
        $ids = [];
        $seen = [];
        $pending = [$root->id];

        while ($pending !== []) {
            $id = array_pop($pending);
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $ids[] = $id;
            foreach ($children->get($id, collect()) as $child) {
                $pending[] = $child->id;
            }
        }

        return $ids;
    }

    private function mediaType(string $mime): string
    {
        return match (true) {
            in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) => 'image',
            str_starts_with($mime, 'video/') => 'video',
            in_array($mime, ['application/pdf', 'text/plain', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'], true) => 'document',
            default => 'other',
        };
    }

    private function extensionFor(string $mime): string
    {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            'application/pdf' => 'pdf',
            default => 'bin',
        };
    }

    private function safeArchiveSegment(string $name): string
    {
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F]/', '', str_replace(['/', '\\'], '_', $name)));

        return $name === '' || in_array($name, ['.', '..'], true) ? 'item' : $name;
    }

    private function deleteIfPresent(array $paths): void
    {
        foreach ($paths as $path) {
            if (Storage::disk('private')->exists($path) && ! Storage::disk('private')->delete($path)) {
                throw new RuntimeException('A file could not be removed from private storage.');
            }
        }
    }
}
