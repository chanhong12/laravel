<?php

namespace Tests\Feature;

use App\Models\FileUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FileUploadSecurityAndStressTest extends TestCase
{
    use RefreshDatabase;

    private function minimalValidCsvContent(): string
    {
        return "UNIQUE_KEY\nrow-1\n";
    }

    public function test_rejects_non_csv_extension()
    {
        $file = UploadedFile::fake()->create('malware.php', 100, 'application/x-php');

        $response = $this->postJson('/api/file-uploads', [
            'file' => $file,
        ]);

        $response->assertStatus(422);
    }

    public function test_rejects_oversized_file()
    {
        $file = UploadedFile::fake()->create('big.csv', 11000);

        $response = $this->postJson('/api/file-uploads', [
            'file' => $file,
        ]);

        $response->assertStatus(422);
    }

    public function test_nonexistent_upload_returns_404()
    {
        $response = $this->getJson('/api/file-uploads/99999');

        $response->assertStatus(404);
    }

    public function test_path_traversal_in_original_name_is_not_written_outside_uploads()
    {
        $content = $this->minimalValidCsvContent();
        $file = UploadedFile::fake()->createWithContent('../../../escape.csv', $content);

        $response = $this->postJson('/api/file-uploads', [
            'file' => $file,
        ]);

        $response->assertSuccessful();
        $upload = FileUpload::first();
        $this->assertNotNull($upload);
        $this->assertStringNotContainsString('..', $upload->filename);
        $this->assertStringEndsWith('escape.csv', $upload->filename);
        $this->assertFileExists(storage_path('app/uploads/' . $upload->filename));
    }

    public function test_burst_uploads_complete_without_errors()
    {
        $content = $this->minimalValidCsvContent();

        for ($i = 0; $i < 25; $i++) {
            $file = UploadedFile::fake()->createWithContent("batch-{$i}.csv", $content);
            $response = $this->postJson('/api/file-uploads', [
                'file' => $file,
            ]);
            $response->assertSuccessful();
        }

        $this->assertSame(25, FileUpload::count());
    }
}
