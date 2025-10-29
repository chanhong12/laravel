<?php

namespace App\Jobs;

use App\Models\FileUpload;
use App\Services\CsvProcessingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessCsvFile implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $fileUpload;
    public $tries = 3;
    public $timeout = 600; // 10 minutes
    public $backoff = [60, 120, 240]; // Exponential backoff in seconds

    private const BATCH_SIZE = 100; // Process in batches of 100

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(FileUpload $fileUpload)
    {
        $this->fileUpload = $fileUpload;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(CsvProcessingService $csvService)
    {
        $this->fileUpload->update(['status' => 'processing']);

        $handle = null;
        
        try {
            $filePath = storage_path('app/uploads/' . $this->fileUpload->filename);
            
            if (!file_exists($filePath)) {
                throw new \Exception('File not found: ' . $this->fileUpload->filename);
            }

            $handle = fopen($filePath, 'r');
            if (!$handle) {
                throw new \Exception('Cannot open file: ' . $filePath);
            }

            // Read header row
            $headers = fgetcsv($handle);
            if (!$headers || empty($headers)) {
                throw new \Exception('Empty or invalid CSV file');
            }

            // Map headers using service
            $columnMap = $csvService->mapHeaders($headers);

            // Validate required columns
            if (empty($columnMap['unique_key']) || $columnMap['unique_key'] === null) {
                throw new \Exception('Required column UNIQUE_KEY not found in CSV');
            }

            // Count total rows
            $rowCount = $this->countRows($filePath);
            $this->fileUpload->update(['total_rows' => $rowCount]);

            // Process rows in batches
            $batch = [];
            $processedCount = 0;
            
            while (($row = fgetcsv($handle)) !== false) {
                $data = $csvService->parseRow($row, $columnMap);
                
                if ($data) {
                    $batch[] = $data;
                    
                    // Process batch when it reaches batch size
                    if (count($batch) >= self::BATCH_SIZE) {
                        $processedInBatch = $csvService->processBatch($batch, $this->fileUpload->id);
                        $processedCount += $processedInBatch;
                        $batch = [];
                        
                        // Update progress
                        $this->fileUpload->update(['processed_rows' => $processedCount]);
                    }
                }
            }

            // Process remaining batch
            if (!empty($batch)) {
                $processedInBatch = $csvService->processBatch($batch, $this->fileUpload->id);
                $processedCount += $processedInBatch;
            }

            $this->fileUpload->update([
                'status' => 'completed',
                'processed_rows' => $processedCount,
                'finished_at' => now(),
            ]);

            Log::info('CSV processing completed', [
                'file_upload_id' => $this->fileUpload->id,
                'total_rows' => $rowCount,
                'processed_rows' => $processedCount,
            ]);

        } catch (\Exception $e) {
            Log::error('CSV processing failed', [
                'file_upload_id' => $this->fileUpload->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->fileUpload->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'finished_at' => now(),
            ]);
            
            throw $e;
        } finally {
            if ($handle) {
                fclose($handle);
            }
        }
    }

    /**
     * Count total rows in CSV file
     *
     * @param string $filePath
     * @return int
     */
    private function countRows(string $filePath): int
    {
        $count = 0;
        $handle = fopen($filePath, 'r');
        
        if ($handle) {
            fgetcsv($handle); // Skip header
            while (fgetcsv($handle) !== false) {
                $count++;
            }
            fclose($handle);
        }
        
        return $count;
    }

    /**
     * Handle a job failure.
     *
     * @param \Exception $exception
     * @return void
     */
    public function failed(\Exception $exception)
    {
        Log::error('CSV processing job failed permanently', [
            'file_upload_id' => $this->fileUpload->id,
            'error' => $exception->getMessage(),
        ]);

        $this->fileUpload->update([
            'status' => 'failed',
            'error_message' => 'Job failed after ' . $this->tries . ' attempts: ' . $exception->getMessage(),
            'finished_at' => now(),
        ]);
    }
}
