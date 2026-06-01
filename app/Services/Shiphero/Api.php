<?php

namespace App\Services\Shiphero;

use App\Services\Logger\Shiphero as Logger;
use App\Services\Shiphero\Snapshot\InventoryGenerateSnapshotInput;
use GraphQL\Mutation;
use GraphQL\Query;
use GraphQL\Variable;

class Api
{
    /** @var Client */
    private $client;

    /** @var Auth */
    private $auth;

    /** @var Logger */
    private $log;

    public function __construct(Auth $auth, Client $client, Logger $log)
    {
        $this->auth = $auth;
        $this->client = $client;
        $this->log = $log;
    }

    /**
     * @throws \Exception
     */
    public function setCredentials()
    {
        $accessToken = $this->auth->getAccessToken();
        $this->client->setAccessToken($accessToken);
    }

    /**
     * @param $inventorySnapshotInput
     *
     * @return mixed
     * @throws \Exception
     */
    public function inventoryGenerateSnapshot(InventoryGenerateSnapshotInput $inventorySnapshotInput)
    {
        $mutation = (new Mutation('inventory_generate_snapshot'))
            ->setVariables([new Variable('data', 'InventoryGenerateSnapshotInput', true)])
            ->setArguments(['data' => '$data'])
            ->setSelectionSet([
                'request_id',
                (new Query('snapshot'))
                    ->setSelectionSet([
                        'snapshot_id',
                        'job_user_id',
                        'warehouse_id',
                        'notification_email',
                        'status',
                        'error',
                        'created_at',
                        'enqueued_at',
                        'updated_at',
                        'snapshot_url',
                        'snapshot_expiration'
                    ])
            ]);

        $snapshot = ($this->client->runQuery(
            $mutation,
            true,
            ['data' => [
                'warehouse_id' => $inventorySnapshotInput->getWarehouseId(),
                'notification_email' => $inventorySnapshotInput->getNotificationEmail()
            ]])
        )->getData();

        if (!empty($snapshot['errors']))
            throw new \Exception('Inventory snapshot was not generated. ' . json_encode($snapshot['errors'][0]));

        return $snapshot['inventory_generate_snapshot']['snapshot'];
    }

    /**
     * @param string $snapshotId
     *
     * @return mixed
     * @throws \Exception
     */
    public function inventorySnapshot(string $snapshotId)
    {
        $query = (new Query('inventory_snapshot'))
            ->setArguments(["snapshot_id" => $snapshotId])
            ->setSelectionSet([
                'request_id',
                (new Query('snapshot'))
                    ->setSelectionSet([
                        'snapshot_id',
                        'warehouse_id',
                        'status',
                        'error',
                        'created_at',
                        'enqueued_at',
                        'updated_at',
                        'snapshot_url'
                    ]),
            ]);

        $snapshot = $this->client->runQuery(
            $query,
            true
        )->getData();

        if (!empty($snapshot['errors'])) {
            throw new \Exception('Snapshot was not found. ' . json_encode($snapshot['errors'][0]));
        }

        return $snapshot['inventory_snapshot']['snapshot'];
    }
}