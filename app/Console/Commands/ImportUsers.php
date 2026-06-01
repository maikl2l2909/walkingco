<?php

namespace App\Console\Commands;

use App\Services\Csv;
use App\Services\Logger\ImportUsers as Logger;
use App\Models\BackpackUser as User;
use Backpack\PermissionManager\app\Models\Role;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Exception;
use Illuminate\Support\Facades\Hash;

/**
 * Class ImportUsers
 * @package App\Console\Commands
 */
class ImportUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:import {--file=} {--role=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command for the import users from csv file';

    /**
     * @param Csv $csv
     * @param Logger $log
     * @param Repository $config
     */
    public function handle(Csv $csv, Logger $log, Repository $config): void
    {
        $fileName = $this->option('file');
        $role = $this->option('role') ? Role::where('name', $this->option('role'))->first() : null;
        if ($fileName && $role) {
            $uploadPath = $config->get('app.inventory_upload_path');
            $path = $uploadPath.DIRECTORY_SEPARATOR.$fileName;
            try {
                $csv->initReader($path);
                $csv->read(static function ($rows) use ($role, $log) {
                    foreach ($rows as $index => $row) {
                        if ($index > 0 && isset($row['Store'], $row['Public Ip Address'], $row['User Name'], $row['Password'])) {
                            try {
                                $user = User::firstOrCreate([
                                    'email' => $row['User Name'],
                                ], [
                                    'name' => 'store'.$row['Store'],
                                    'allowed_ips' => !empty($row['Public Ip Address']) ? $row['Public Ip Address'] : '1.1.1.1',
                                    'password' => Hash::make($row['Password'])
                                ]);
                                $user->roles()->sync($role);
                            } catch (Exception $e) {
                                $log->info(sprintf('ERROR FILE: %s, Store: %s, IP: %s, Email: %s, Message: %s, Code: %s',
                                    __CLASS__,
                                    $row['Store'],
                                    $row['Public Ip Address'],
                                    $row['User Name'],
                                    $e->getMessage(),
                                    $e->getCode()
                                ));
                            }
                        }
                    }
                });
            } catch (Exception $e) {
                $log->info(sprintf('ERROR FILE: %s, Message: %s, Code: %s', __CLASS__, $e->getMessage(),
                    $e->getCode()));
            }
        }
    }
}