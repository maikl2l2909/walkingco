<?php

namespace App\Services\Logger;

class Base
{
    protected $logger;

    /**
     * @param       $message
     * @param array $details
     */
    public function error(string $message, array $details = [])
    {
        $this->logger->error($message . '; ' . $this->prepareErrorMessage($details));
    }

    /**
     * @param string $message
     * @param array  $details
     */
    public function info(string $message, array $details = [])
    {
        $this->logger->info("{$message};" . $this->prepareErrorMessage($details));
    }

    /**
     * @param array $params
     * @param int   $maxErrorMessageLength
     *
     * @return string
     */
    protected function prepareErrorMessage(array $params, $maxErrorMessageLength = 500)
    {
        $error  = '';
        if (!empty($params)) {
            foreach ($params as $key => $value) {
                if (strlen($value) > $maxErrorMessageLength) {
                    $value = substr($value, 0, $maxErrorMessageLength) . '...';
                }
                $error .= "$key: $value; ";
            }
        }

        return $error;
    }

    /**
     * @param string $fileName
     *
     * @return string
     */
    protected function getLogPath(string $fileName) {

        return storage_path('logs' . DIRECTORY_SEPARATOR . $fileName);
    }
}