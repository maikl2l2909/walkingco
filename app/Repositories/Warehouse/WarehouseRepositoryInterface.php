<?php

namespace App\Repositories\Warehouse;

interface WarehouseRepositoryInterface
{
    public function getByShipheroId(string $id);

    public function getAll();

    public function getDropshipWarehouse();
}
