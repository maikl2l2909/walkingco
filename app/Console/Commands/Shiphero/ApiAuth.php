<?php

namespace App\Console\Commands\Shiphero;

use App\Services\Shiphero\Auth;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ApiAuth extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shiphero:auth {username}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Authorization to Shiphero';

    private $auth;

    /**
     * Create a new command instance.
     *
     * @param Auth $auth
     */
    public function __construct(Auth $auth)
    {
        parent::__construct();
        $this->auth = $auth;
    }

    /**
     * Execute the console command.
     *
     */
    public function handle()
    {
        try {
            $this->auth->authorize($this->argument('username'), $this->secret('password?'));
        } catch (\Exception $exception) {
            Log::error('Shiphero authorization failed. ' . $exception->getMessage());
        }
    }
}
