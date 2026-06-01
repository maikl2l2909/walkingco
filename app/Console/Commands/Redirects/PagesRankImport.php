<?php

namespace App\Console\Commands\Redirects;

use App\Models\PageRank;
use App\Models\ShopifyStore;
use App\Services\Logger\Logger;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;

class PagesRankImport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pages-rank:import {--file=} {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import pages rank';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @param Repository $config
     * @param Logger     $log
     */
    public function handle(Repository $config, Logger $log)
    {
        $this->info('Pages rank import is started');
        $uploadPath = $config->get('app.inventory_upload_path');
        $fileName   = $this->option('file');
        $path       = $uploadPath.DIRECTORY_SEPARATOR.$fileName;
        $store      = ShopifyStore::getByShopifyDomain($this->option('domain'));

        if (empty($store)) {
            $this->error('Store is not found');
            return;
        }

        if ( ! file_exists($path)) {
            $this->error('Import file was not found');
        }

        if ( ! ini_get("auto_detect_line_endings")) {
            ini_set("auto_detect_line_endings", '1');
        }

        try {
            PageRank::addFromFile($path, $store->id);
        } catch (\Exception $exception) {
            $log->error('Pages rank import failed', [
                'Error message' => $exception->getMessage()
            ]);
        }

        $this->info('Pages rank import is finished');
    }
}
