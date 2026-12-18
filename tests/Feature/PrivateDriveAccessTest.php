<?php

namespace Tests\Feature;

use App\Livewire\Explorer;
use App\Models\DriveFile;
use App\Models\Folder;
use App\Models\ShareLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PrivateDriveAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_file_route_requires_authentication(): void
    {
        $owner = User::query()->create([
            'name' => 'Owner',
            'email' => 'owner@example.test',
            'password' => 'long-test-password',
        ]);
        $file = $this->createFile($owner);

        $this->get(route('files.show', $file))
            ->assertRedirect(route('login'));
    }

    public function test_owner_can_log_in_with_email_and_remains_remembered(): void
    {
        $owner = User::query()->create([
            'name' => 'Owner',
            'email' => 'owner@example.test',
            'password' => 'long-test-password',
        ]);

        $this->post(route('login.store'), [
            'email' => 'owner@example.test',
            'password' => 'long-test-password',
        ])->assertRedirect(route('drive'));

        $this->assertAuthenticatedAs($owner);
        $this->assertNotNull($owner->fresh()->remember_token);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_nested_drive_breadcrumbs_do_not_query_each_parent_folder(): void
    {
        $owner = User::query()->create([
            'name' => 'Owner',
            'email' => 'owner@example.test',
            'password' => 'long-test-password',
        ]);
        $root = Folder::query()->create(['user_id' => $owner->id, 'name' => 'Root']);
        $child = Folder::query()->create(['user_id' => $owner->id, 'parent_id' => $root->id, 'name' => 'Child']);
        $grandchild = Folder::query()->create(['user_id' => $owner->id, 'parent_id' => $child->id, 'name' => 'Grandchild']);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($owner)
            ->get(route('drive', $grandchild))
            ->assertOk()
            ->assertSee('Root')
            ->assertSee('Child')
            ->assertSee('Grandchild');

        $folderQueryCount = collect(DB::getQueryLog())
            ->filter(fn (array $query): bool => str_contains(strtolower($query['query']), 'from "folders"'))
            ->count();

        DB::disableQueryLog();
        $this->assertSame(3, $folderQueryCount);
    }

    public function test_grid_columns_can_be_set_to_three_four_or_five(): void
    {
        $explorer = new Explorer();

        foreach ([3, 4, 5] as $columns) {
            $explorer->setGridColumns($columns);
            $this->assertSame($columns, $explorer->gridColumns);
        }
    }

    public function test_grid_columns_reject_values_outside_the_supported_range(): void
    {
        try {
            (new Explorer())->setGridColumns(6);
            $this->fail('Unsupported grid column counts must be rejected.');
        } catch (HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
        }
    }

    public function test_share_link_cannot_download_file_outside_its_folder_scope(): void
    {
        Storage::fake('private');
        $owner = User::query()->create([
            'name' => 'Owner',
            'email' => 'owner@example.test',
            'password' => 'long-test-password',
        ]);
        $root = Folder::query()->create(['user_id' => $owner->id, 'name' => 'Shared']);
        $child = Folder::query()->create(['user_id' => $owner->id, 'parent_id' => $root->id, 'name' => 'Child']);
        $inScope = $this->createFile($owner, $child);
        $outside = $this->createFile($owner);
        $token = Str::random(64);

        ShareLink::query()->create([
            'user_id' => $owner->id,
            'folder_id' => $root->id,
            'token' => $token,
        ]);

        $this->withSession(['share_access.'.$token => true])
            ->get(route('shares.files.download', [$token, $inScope]))
            ->assertOk();

        $this->withSession(['share_access.'.$token => true])
            ->get(route('shares.files.download', [$token, $outside]))
            ->assertNotFound();
    }

    private function createFile(User $owner, ?Folder $folder = null): DriveFile
    {
        $relativePath = 'users/'.$owner->id.'/'.Str::uuid().'.bin';
        Storage::disk('private')->put($relativePath, 'private-test-content');

        return DriveFile::query()->create([
            'user_id' => $owner->id,
            'folder_id' => $folder?->id,
            'original_name' => 'private.bin',
            'stored_name' => basename($relativePath),
            'path' => $relativePath,
            'mime_type' => 'application/octet-stream',
            'media_type' => 'other',
            'size_bytes' => 20,
        ]);
    }
}
