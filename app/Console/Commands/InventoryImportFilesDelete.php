<?php

namespace App\Console\Commands;

use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use App\Services\Logger\Logger;

class InventoryImportFilesDelete extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory-files:delete {--period=30}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete old files';

    private $filesystem;
    private const FILENAMES = [
        'twc_products_deltas',
        'dropshipinv',
        'inventory',
    ];

    /**
     * @var Repository
     */
    private $config;

    /**
     * Create a new command instance.
     *
     * @param Filesystem $filesystem
     * @param Repository $config
     */
    public function __construct(Filesystem $filesystem, Repository $config)
    {
        parent::__construct();
        $this->filesystem = $filesystem;
        $this->config = $config;
    }

    /**
     * Execute the console command.
     *
     * @param Logger $log
     *
     * @return mixed
     */
    public function handle(Logger $log)
    {
        $directoryPath = $this->config->get('app.inventory_upload_path');
        $periodForRemove = 60 * 60 * 24 * $this->option('period');
        $files = $this->filesystem->files($directoryPath);

        foreach (self::FILENAMES as $filename) {
            foreach ($files as $file) {
                try {
                    $fName = $this->filesystem->name($file);
                    if (strpos($fName, $filename) !== false) {
                        $nameParts = explode('_', $fName);
                        $fileCreatedAt = (int)array_pop($nameParts);
                        if ($fileCreatedAt) {
                            if (time() - $fileCreatedAt > $periodForRemove) {
                                $this->filesystem->delete($file);
                            }
                        }
                    }
                } catch (\Exception $exception) {
                    $log->error('File deletion failed', [
                        'Error message' => $exception->getMessage(),
                    ]);
                }
            }
        }
    }
}
