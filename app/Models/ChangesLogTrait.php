<?php
/**
 * Created by PhpStorm.
 * User: user
 * Date: 5.9.19
 * Time: 10.43
 */

namespace App\Models;


use Illuminate\Support\Facades\Log;

trait ChangesLogTrait
{
    public function saveToChangedField($model = null)
    {
        try {
            ChangesLog::insert([
                'ids'        => isset($this->crud->entry) ? $this->crud->entry->id : $model->getId(),
                'user_id'    => backpack_user()->id,
                'table_name' => isset($this->crud->entry) ? $this->crud->entry->getTable() : $model->getTable(),
            ]);
        } catch (\Exception $exception) {
            Log::error('Inserting into changes log was failed. ' . $exception->getMessage());
        }
    }
}