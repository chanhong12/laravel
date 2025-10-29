<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CsvProcessingService
{
    /**
     * Process a batch of products with UPSERT logic
     *
     * @param array $products
     * @param int $fileUploadId
     * @return int Number of processed records
     */
    public function processBatch(array $products, int $fileUploadId): int
    {
        if (empty($products)) {
            return 0;
        }

        $processed = 0;

        try {
            DB::beginTransaction();

            foreach ($products as $productData) {
                if (empty($productData['unique_key'])) {
                    continue;
                }

                Product::updateOrCreate(
                    ['unique_key' => $productData['unique_key']],
                    array_merge($productData, ['file_upload_id' => $fileUploadId])
                );
                $processed++;
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Batch processing failed', [
                'file_upload_id' => $fileUploadId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }

        return $processed;
    }

    /**
     * Map CSV headers to database fields
     *
     * @param array $headers
     * @return array
     */
    public function mapHeaders(array $headers): array
    {
        // Normalize headers
        $normalizedHeaders = array_map(function($header) {
            return strtoupper(trim(preg_replace('/[^A-Za-z0-9_]/', '', $header)));
        }, $headers);

        $columnMapping = [
            'unique_key' => ['UNIQUEKEY', 'UNIQUE_KEY'],
            'product_title' => ['PRODUCTTITLE', 'PRODUCT_TITLE'],
            'product_description' => ['PRODUCTDESCRIPTION', 'PRODUCT_DESCRIPTION'],
            'style_number' => ['STYLE', 'STYLE#'],
            'sanmar_mainframe_color' => ['SANMARMAINFRAMECOLOR', 'SANMAR_MAINFRAME_COLOR'],
            'size' => ['SIZE'],
            'color_name' => ['COLORNAME', 'COLOR_NAME'],
            'piece_price' => ['PIECEPRICE', 'PIECE_PRICE'],
        ];

        $columnMap = [];

        foreach ($columnMapping as $dbField => $possibleHeaders) {
            $index = null;

            // Try exact match
            foreach ($possibleHeaders as $header) {
                $searchIndex = array_search($header, $normalizedHeaders);
                if ($searchIndex !== false) {
                    $index = $searchIndex;
                    break;
                }
            }

            // Try normalized partial match
            if ($index === null) {
                foreach ($headers as $idx => $h) {
                    $normalizedH = strtoupper(trim(preg_replace('/[^A-Za-z0-9_]/', '', $h)));
                    foreach ($possibleHeaders as $ph) {
                        $normalizedPh = str_replace(['_', '#'], '', $ph);
                        $normalizedHClean = str_replace(['_', '#'], '', $normalizedH);
                        if (stripos($normalizedHClean, $normalizedPh) !== false) {
                            $index = $idx;
                            break 2;
                        }
                    }
                }
            }

            $columnMap[$dbField] = $index;
        }

        return $columnMap;
    }

    /**
     * Parse and clean a CSV row
     *
     * @param array $row
     * @param array $columnMap
     * @return array|null
     */
    public function parseRow(array $row, array $columnMap): ?array
    {
        $data = [];

        foreach ($columnMap as $field => $index) {
            if ($index !== null && isset($row[$index])) {
                $value = $row[$index];

                // Convert to string if not already
                $value = (string) $value;

                // Clean non-UTF-8 characters
                $value = $this->cleanUtf8($value);

                // Special handling for piece_price
                if ($field === 'piece_price') {
                    $value = preg_replace('/[^0-9.]/', '', $value);
                    $value = $value ? (float) $value : null;
                }

                $data[$field] = $value ?: null;
            } else {
                $data[$field] = null;
            }
        }

        return !empty($data['unique_key']) ? $data : null;
    }

    /**
     * Clean UTF-8 string
     *
     * @param string $value
     * @return string
     */
    private function cleanUtf8(string $value): string
    {
        // Convert to UTF-8
        $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        
        // Remove invalid UTF-8 characters
        $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        
        // Strip control characters except newlines and tabs
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        
        // Trim whitespace
        return trim($value);
    }
}

