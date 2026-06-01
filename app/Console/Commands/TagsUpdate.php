<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\Logger\Logger;
use Illuminate\Console\Command;

class TagsUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tags:update {itemId} {className}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update tags for predefined products list';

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
     * @return mixed
     */
    public function handle(Logger $log)
    {
        try {
            $Model = resolve('App\\Models\\'.$this->argument('className'));
            $itemId = $this->argument('itemId');

            $Model::chunkedUpdateDependentTags($itemId, function ($clsvenstyclrs) {
                $list = $clsvenstyclrs->map(function ($item) {
                    return $item->clsvenstyclr;
                })->toArray();
                Product::updateTagsByClsvenstyclr($list);
            });
        } catch (\Exception $exception) {
            $log->error('Tags update failed.', [
                'Error message' => $exception->getMessage()
            ]);
        }
    }
}
