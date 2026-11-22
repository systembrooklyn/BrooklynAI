<?php

namespace Tests\Feature\Execution\Drive;

use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveUploadFileHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Fakes\FakeGoogleCredentialsResolver;
use Tests\Support\Fakes\FakeGoogleDriveFileUploader;
use Tests\TestCase;

final class DriveUploadFileHandlerOwnershipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function handler(): DriveUploadFileHandler
    {
        return new DriveUploadFileHandler(
            new FakeGoogleCredentialsResolver,
            new FakeGoogleDriveFileUploader,
        );
    }

    public function test_uploads_file_under_own_downloads_directory(): void
    {
        Storage::disk('local')->put('drive-downloads/42/report.pdf', 'pdf-bytes');

        $result = $this->handler()->handle(42, null, [
            'storage_path' => 'drive-downloads/42/report.pdf',
            'filename' => 'report.pdf',
            'mime_type' => 'application/pdf',
        ]);

        $this->assertSame('report.pdf', $result['filename']);
        $this->assertSame(9, $result['size']);
    }

    public function test_uploads_file_under_own_exports_directory(): void
    {
        Storage::disk('local')->put('drive-exports/42/export.docx', 'docx-bytes');

        $result = $this->handler()->handle(42, null, [
            'storage_path' => 'drive-exports/42/export.docx',
            'filename' => 'export.docx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);

        $this->assertSame('export.docx', $result['filename']);
    }

    public function test_rejects_file_under_other_users_downloads_directory(): void
    {
        Storage::disk('local')->put('drive-downloads/99/other.pdf', 'other-user-bytes');

        $this->expectException(ActionInvocationFailed::class);
        $this->expectExceptionMessage('storage_path');

        $this->handler()->handle(42, null, [
            'storage_path' => 'drive-downloads/99/other.pdf',
            'filename' => 'other.pdf',
            'mime_type' => 'application/pdf',
        ]);
    }

    public function test_rejects_file_under_other_users_exports_directory(): void
    {
        Storage::disk('local')->put('drive-exports/99/other.docx', 'other-user-bytes');

        $this->expectException(ActionInvocationFailed::class);
        $this->expectExceptionMessage('storage_path');

        $this->handler()->handle(42, null, [
            'storage_path' => 'drive-exports/99/other.docx',
            'filename' => 'other.docx',
            'mime_type' => 'application/pdf',
        ]);
    }

    public function test_rejects_traversal_into_other_user_directory(): void
    {
        Storage::disk('local')->put('drive-downloads/99/other.pdf', 'other-user-bytes');

        $this->expectException(ActionInvocationFailed::class);
        $this->expectExceptionMessage('storage_path');

        $this->handler()->handle(42, null, [
            'storage_path' => 'drive-downloads/42/../99/other.pdf',
            'filename' => 'other.pdf',
            'mime_type' => 'application/pdf',
        ]);
    }

    public function test_rejects_symlink_escaping_storage_root(): void
    {
        $family = PHP_OS_FAMILY;
        if ($family !== 'Linux' && $family !== 'Darwin') {
            $this->markTestSkipped('Symlink escape test requires a POSIX-like filesystem (Linux or macOS). Current family: ' . $family);
        }

        $externalDir = sys_get_temp_dir() . '/brooklynai_test_' . bin2hex(random_bytes(4));
        @mkdir($externalDir, 0777, true);
        $externalFile = $externalDir . '/secret.txt';
        file_put_contents($externalFile, 'secret');

        Storage::disk('local')->makeDirectory('drive-downloads/42');
        $linkPath = Storage::disk('local')->path('drive-downloads/42/evil.txt');

        if (! @symlink($externalFile, $linkPath)) {
            @unlink($externalFile);
            @rmdir($externalDir);
            $this->markTestSkipped('Unable to create symlink on this filesystem.');
        }

        try {
            $this->handler()->handle(42, null, [
                'storage_path' => 'drive-downloads/42/evil.txt',
                'filename' => 'evil.txt',
                'mime_type' => 'text/plain',
            ]);
            $this->fail('Expected ActionInvocationFailed for symlink escaping storage root.');
        } catch (ActionInvocationFailed $e) {
            $this->assertStringContainsString('storage_path', $e->getMessage());
        } finally {
            @unlink($linkPath);
            @unlink($externalFile);
            @rmdir($externalDir);
        }
    }

    public function test_rejects_symlink_to_other_users_file(): void
    {
        $family = PHP_OS_FAMILY;
        if ($family !== 'Linux' && $family !== 'Darwin') {
            $this->markTestSkipped('Symlink cross-user test requires a POSIX-like filesystem (Linux or macOS). Current family: ' . $family);
        }

        Storage::disk('local')->put('drive-downloads/99/other.pdf', 'other-user-bytes');
        Storage::disk('local')->makeDirectory('drive-downloads/42');

        $linkPath = Storage::disk('local')->path('drive-downloads/42/redirect.pdf');
        $targetPath = Storage::disk('local')->path('drive-downloads/99/other.pdf');

        if (! @symlink($targetPath, $linkPath)) {
            $this->markTestSkipped('Unable to create symlink on this filesystem.');
        }

        try {
            $this->handler()->handle(42, null, [
                'storage_path' => 'drive-downloads/42/redirect.pdf',
                'filename' => 'redirect.pdf',
                'mime_type' => 'application/pdf',
            ]);
            $this->fail('Expected ActionInvocationFailed for symlink to other user file.');
        } catch (ActionInvocationFailed $e) {
            $this->assertStringContainsString('storage_path', $e->getMessage());
        } finally {
            @unlink($linkPath);
        }
    }

    public function test_rejects_windows_backslash_traversal(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->markTestSkipped('Windows-specific test. Current family: ' . PHP_OS_FAMILY);
        }

        Storage::disk('local')->put('drive-downloads/99/other.pdf', 'other-user-bytes');

        $this->expectException(ActionInvocationFailed::class);
        $this->expectExceptionMessage('storage_path');

        $this->handler()->handle(42, null, [
            'storage_path' => 'drive-downloads\\42\\..\\99\\other.pdf',
            'filename' => 'other.pdf',
            'mime_type' => 'application/pdf',
        ]);
    }
}
