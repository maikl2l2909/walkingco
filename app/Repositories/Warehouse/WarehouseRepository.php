<?php

namespace App\Repositories\Warehouse;

use App\Models\Warehouse\Warehouse;

class WarehouseRepository implements WarehouseRepositoryInterface
{
    /**
     * @var Warehouse
     */
    private $Warehouse;

    public function __construct(Warehouse $Warehouse)
    {
        $this->Warehouse = $Warehouse;
    }

    public function getByShipheroId(string $id)
    {
        return $this->Warehouse
            ->query()
            ->where('shiphero_id', $id)
            ->firstOrFail();
    }

    public function getAll()
    {
        return $this->Warehouse->query()
            ->get();
    }

    public function getDropshipWarehouse()
    {
        return $this->Warehouse
            ->query()
            ->where('platform', 'dropship')
            ->first();
    }
}
