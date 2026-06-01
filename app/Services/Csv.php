<?php

namespace App\Services;

use League\Csv\Reader;
use League\Csv\Statement;

/**
 * Class Csv
 * @package App
 */
class Csv
{
    private static $limit = 5000;

    /**
     * @var Reader
     */
    private $reader;

    /**
     * @param string $filePath
     */
    public function initReader(string $filePath)
    {
        $this->reader = Reader::createFromPath($filePath, 'r')->setHeaderOffset(0);
    }

    /**
     * @param callable $callback
     * @param int      $limit
     *
     * @throws \League\Csv\Exception
     */
    public function read(callable $callback, int $limit = 0)
    {
        if (!isset($this->reader)) {
            throw new \RuntimeException('Csv reader was not initialized');
        }

        $pageSize = $limit ?: self::$limit;
        $rows = collect(1);

        for ($i = 0; $rows->count(); $i++) {
            $rows = (new Statement())->offset($i * $pageSize)->limit($pageSize)->process($this->reader);
            $callback($rows);
        }
    }

    public function getHeader()
    {
        return $this->reader->getHeader();
    }

    /**
     * @param      $file
     * @param null $requiredColumn
     *
     * @return array
     * @throws \League\Csv\Exception
     * @throws \Exception
     */
    public function getContent($file, $requiredColumn = null) : array
    {
        $this->initReader($file);
        $data = [];
        $header = $this->getHeader();

        if ($requiredColumn && $header[0] !== $requiredColumn) {
            throw new \Exception('The file has invalid columns structure. Must be: column 1 = clsvenstyclr');
        }

        $this->read(function($rows) use (&$data) {
            foreach ($rows->getRecords() as $item) {
                $data[] = $item;
            }
        }, 100);

        return $data;
    }
}