<?php

namespace App\Console\Commands;

use App\CSVReader;
use App\Enums\FileType;
use App\Models\File;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DownloadListOfFiles extends Command
{
    protected $signature = 'app:download-list-of-files
                            {--concurrency=20 : Number of URLs to download concurrently}
                            {--timeout=30 : HTTP timeout in seconds}';

    protected $description = 'Downloads the list of images specified in seeders/data/images.csv';

    public function handle()
    {
        $csv = (new CSVReader(database_path('seeders/data/images.csv'), []))
            ->read();

        $urls = array_map(
            fn ($row) => $row['url'],
            $csv->getData()
        );

        $total = count($urls);

        $this->info("Processing {$total} URLs");

        if (! Storage::directoryExists('imported')) {
            Storage::makeDirectory('imported');
        }

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $concurrency = max(1, (int) $this->option('concurrency'));
        $timeout = max(1, (int) $this->option('timeout'));

        /*
         * Process URLs in batches.
         *
         * Using batches instead of sending all requests at once prevents
         * thousands of simultaneous connections when the CSV is large.
         */
        foreach (array_chunk($urls, $concurrency) as $batch) {
            $this->processBatch($batch, $timeout, $bar);
        }

        $bar->finish();
        $this->newLine();
    }

    protected function processBatch(array $urls, int $timeout, $bar): void
    {
        $downloads = [];
        $filenames = [];

        /*
         * First determine which files already exist.
         */
        foreach ($urls as $url) {
            try {
                $filename = $this->getFilename($url);

                $filenames[$url] = $filename;

                if (Storage::fileExists('imported/' . $filename)) {
                    $this->handleExistingFile($filename);
                    $bar->advance();

                    continue;
                }

                $downloads[$url] = $filename;
            } catch (Throwable $e) {
                $this->warn("\nFailed to prepare {$url}: {$e->getMessage()}");
                $bar->advance();
            }
        }

        if (empty($downloads)) {
            return;
        }

        $urls = array_keys($downloads);

        /*
         * Download all missing files in this batch concurrently.
         */
        /**
         * @var array<\Illuminate\Http\Client\Response> $responses
         */
        $responses = Http::pool(function (Pool $pool) use ($downloads, $timeout) {
            $requests = [];

            foreach ($downloads as $url => $filename) {
                $requests[$url] = $pool
                    ->timeout($timeout)
                    ->get($url);
            }

            return $requests;
        });

        $responses = array_combine($urls, $responses);

        /*
         * Process the responses.
         */
        $filesToInsert = [];
        foreach ($downloads as $url => $filename) {
            try {
                $response = $responses[$url];

                if (! $response->successful()) {
                    $this->warn(
                        "\nFailed downloading {$url} (HTTP {$response->status()})"
                    );

                    $bar->advance();

                    continue;
                }

                Storage::put(
                    'imported/' . $filename,
                    $response->body()
                );

                /*
                 * We only need to insert into the database if the record
                 * doesn't already exist.
                 *
                 * The existence check is done here because multiple CSV
                 * entries may point to the same filename.
                 */
                $filesToInsert[] = [
                    'directory' => 'storage/imported',
                    'filename' => $filename,
                    'thumbnail' => preg_replace(
                        '/(\.[^.]+)$/',
                        '_thumb.webp',
                        $filename
                    ),
                    'original_name' => $filename,
                    'type' => FileType::Image,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $bar->advance();
            } catch (Throwable $e) {
                $this->warn(
                    "\nFailed processing {$url}: {$e->getMessage()}"
                );

                $bar->advance();
            }
        }

        /*
         * Insert all new DB records with one query.
         *
         * unique() prevents duplicate filenames inside the same batch.
         */
        if (! empty($filesToInsert)) {
            $filesToInsert = collect($filesToInsert)
                ->unique('filename')
                ->values()
                ->all();

            /*
             * Re-check the database because another process/batch may
             * already have inserted one of these records.
             */
            $existing = File::query()
                ->where('directory', 'storage/imported')
                ->whereIn(
                    'filename',
                    array_column($filesToInsert, 'filename')
                )
                ->pluck('filename')
                ->all();

            if (! empty($existing)) {
                $filesToInsert = array_values(
                    array_filter(
                        $filesToInsert,
                        fn ($file) => ! in_array(
                            $file['filename'],
                            $existing,
                            true
                        )
                    )
                );
            }

            if (! empty($filesToInsert)) {
                File::insert($filesToInsert);
            }
        }
    }

    protected function handleExistingFile(string $filename): void
    {
        $existsInDatabase = File::query()
            ->where('directory', 'storage/imported')
            ->where('filename', $filename)
            ->exists();

        if (! $existsInDatabase) {
            File::create([
                'directory' => 'storage/imported',
                'filename' => $filename,
                'thumbnail' => preg_replace(
                    '/(\.[^.]+)$/',
                    '_thumb.webp',
                    $filename
                ),
                'original_name' => $filename,
                'type' => FileType::Image,
            ]);
        }
    }

    protected function getFilename(string $url): string
    {
        $path = get_url_path($url);

        return substr(
            str_replace('/', '-', $path),
            1,
            strlen($path)
        );
    }
}