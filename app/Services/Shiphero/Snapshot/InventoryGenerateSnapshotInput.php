<?php
/**
 * Created by
 * User: user
 * Date: 3.5.21
 * Time: 14.48
 */

namespace App\Services\Shiphero\Snapshot;


class InventoryGenerateSnapshotInput
{
    /**
     * @var string
     */
    private $warehouseId;
    /**
     * @var string
     */
    private $notificationEmail;
    /**
     * @var string
     */
    private $customerAccountId;
    /**
     * @var string
     */
    private $postUrl;
    /**
     * @var bool
     */
    private $postUrlPreCheck;

    public function __construct(
        string $warehouseId,
        string $notificationEmail,
        string $customerAccountId = null,
        string $postUrl = null,
        bool $postUrlPreCheck = true
    ) {
        $this->warehouseId = $warehouseId;
        $this->notificationEmail = $notificationEmail;
        $this->customerAccountId = $customerAccountId;
        $this->postUrl = $postUrl;
        $this->postUrlPreCheck = $postUrlPreCheck;
    }

    /**
     * @return string
     */
    public function getWarehouseId() : string
    {
        return $this->warehouseId;
    }

    /**
     * @param string $warehouseId
     */
    public function setWarehouseId(string $warehouseId) : void
    {
        $this->warehouseId = $warehouseId;
    }

    /**
     * @return string
     */
    public function getNotificationEmail() : string
    {
        return $this->notificationEmail;
    }

    /**
     * @param string $notificationEmail
     */
    public function setNotificationEmail(string $notificationEmail) : void
    {
        $this->notificationEmail = $notificationEmail;
    }

    /**
     * @return string
     */
    public function getCustomerAccountId() : string
    {
        return $this->customerAccountId;
    }

    /**
     * @param string $customerAccountId
     */
    public function setCustomerAccountId(string $customerAccountId) : void
    {
        $this->customerAccountId = $customerAccountId;
    }

    /**
     * @return string
     */
    public function getPostUrl() : string
    {
        return $this->postUrl;
    }

    /**
     * @param string $postUrl
     */
    public function setPostUrl(string $postUrl) : void
    {
        $this->postUrl = $postUrl;
    }

    /**
     * @return bool
     */
    public function isPostUrlPreCheck() : bool
    {
        return $this->postUrlPreCheck;
    }

    /**
     * @param bool $postUrlPreCheck
     */
    public function setPostUrlPreCheck(bool $postUrlPreCheck) : void
    {
        $this->postUrlPreCheck = $postUrlPreCheck;
    }


}