<?php
/**
 * Created by PhpStorm.
 * User: user
 * Date: 12.11.19
 * Time: 11.04
 */

namespace App\Models;


trait GetDirtyFieldsTrait
{
    public function addGetDirtyMethod()
    {
        $this->crud->macro('getDirty', function ($crud, $request) {
            $model = $crud->model->findOrFail($request['id']);
            $model->fill($request);

            return $model->getDirty();
        });
    }
}