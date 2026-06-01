<?php

namespace App\Console\Commands\Redirects;

use App\Models\ResolvedRedirect;
use App\Models\ShopifyStore;
use App\Services\Logger\Logger;
use Illuminate\Console\Command;
use League\Csv\Writer;

class RedirectsExportToCsv extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'redirects:export-to-csv {--limit=} {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Export resolved redirects to csv file';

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
     * @param Logger $log
     *
     */
    public function handle(Logger $log)
    {
        $this->info('Export to csv is started.');

        try {
            $writer = Writer::createFromPath('storage/csv/redirects_export.csv', 'w+');
            $writer->insertOne(['Redirect from', 'Redirect to']);
            $limit = $this->option('limit');
            $store = ShopifyStore::getByShopifyDomain($this->option('domain'));

            ResolvedRedirect::getChunkedRedirects(function ($redirects) use ($writer, $log) {
                foreach ($redirects as $redirect) {
                    try {
                        $writer->insertOne([$redirect->from, $redirect->to]);
                    } catch (\Exception $exception) {
                        $log->error('Export redirect to csv failed.', [
                            'Error message' => $exception->getMessage()
                        ]);
                    }
                }
            }, $store->id, $limit);
        } catch (\Exception $exception) {
            $log->error('Export redirect to csv failed.', [
                'Error message' => $exception->getMessage()
            ]);
        }

        $this->info('Export to csv is finished.');
    }
}
