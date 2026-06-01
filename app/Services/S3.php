<?php
/**
 * Created by PhpStorm.
 * User: user
 * Date: 10.10.19
 * Time: 9.55
 */

namespace App\Services;

use Illuminate\Contracts\Filesystem\Factory;

class S3
{
    private $storage;
    private $driver;

    public function __construct(Factory $storage)
    {
        $this->storage = $storage->disk('s3');
        $this->driver  = $this->storage->getDriver();
    }

    public function baseUrl()
    {
        return 'https://' . env('AWS_BUCKET') . '.s3.'.env('AWS_DEFAULT_REGION').'.amazonaws.com/';
    }

    public function upload($path, $filename)
    {
        $this->driver->put($filename, file_get_contents($path), [
            'visibility' => 'public',
        ]);

        return $this->baseUrl() . $filename;
    }
}