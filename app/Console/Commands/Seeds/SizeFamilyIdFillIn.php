<?php

namespace App\Console\Commands\Seeds;

use App\Models\Size;
use App\Services\Csv;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SizeFamilyIdFillIn extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sf-id:fill-in {--file=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fill in size_family_id of sizes table';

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
     * @param Csv        $csv
     * @param Repository $config
     *
     */
    public function handle(Csv $csv, Repository $config)
    {
        $uploadPath = $config->get('app.inventory_upload_path');
        $fileName   = $this->option('file');

        try {
            $path = $uploadPath.DIRECTORY_SEPARATOR.$fileName;

            if ( ! file_exists($path)) {
                Log::info('File does not exist: ' . $path);
                return;
            }

            $csv->initReader($path);
            $csv->read(function ($rows) {
                try {
                    foreach ($rows->getRecords() as $item) {
                        Size::find($item['sizes_id'])->update([
                            'size_family_id' => $item['size_family_id']
                        ]);
                    }
                } catch (\Exception $exception) {
                    Log::error('Size_family_id update failed; ' . $exception->getMessage());
                }
            }, 1000);
        } catch (\Exception $exception) {
            Log::error('Size_family_id update failed; ' . $exception->getMessage());
        }
    }
}
