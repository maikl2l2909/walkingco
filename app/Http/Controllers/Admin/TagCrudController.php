<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Command;
use App\Models\ChangesLog;
use App\Models\GetDirtyFieldsTrait;
use App\Models\Tag;
use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\TagRequest as StoreRequest;
use App\Http\Requests\TagRequest as UpdateRequest;
use Backpack\CRUD\CrudPanel;
use Illuminate\Http\Request;

/**
 * Class TagCrudController
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class TagCrudController extends CrudController
{
    use GetDirtyFieldsTrait;

    private $tag;

    public function __construct(Tag $tag)
    {
        parent::__construct();
        $this->tag = $tag;
    }

    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\Tag');
        $this->crud->setRoute(config('backpack.base.route_prefix') . '/tag');
        $this->crud->setEntityNameStrings('tag', 'tags');

        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */

        // TODO: remove setFromDb() and manually define Fields and Columns
        $this->crud->setFromDb();

        // add asterisk for fields that are required in TagRequest
        $this->crud->setRequiredFields(StoreRequest::class, 'create');
        $this->crud->setRequiredFields(UpdateRequest::class, 'edit');

        $this->addGetDirtyMethod();
    }

    public function store(StoreRequest $request)
    {
        // your additional operations before save here
        $redirect_location = parent::storeCrud($request);
        $tag = Tag::where('name', $request->get('name'))
            ->where('tag_group_id', $request->get('tag_group_id'))
            ->where('url', $request->get('url'))
            ->first();
        if ($tag) {
            ChangesLog::insert([
                'ids' => $tag->id,
                'user_id' => backpack_user()->id,
                'table_name' => 'tags'
            ]);
        }
        // your additional operations after save here
        // use $this->data['entry'] or $this->crud->entry
        return $redirect_location;
    }

    public function edit($id) {

        $this->data['entry']      = $this->crud->getEntry($id);
        $this->data['page']       = 'tags';
        $this->data['crud']       = $this->crud;
        $this->data['saveAction'] = $this->getSaveAction();
        $this->data['fields']     = $this->crud->getUpdateFields($id);
        $this->data['title']      = $this->crud->getTitle() ?? trans('backpack::crud.edit').' '.$this->crud->entity_name;
        $this->data['id']         = $id;

        return view('vendor.backpack.crud.edit_mapping_table', $this->data);
    }

    public function editedProductsAmount(Request $request) {
        $tag = Tag::findOrFail($request->id);
        $editedProductsAmount = 0;

        if($tag->name !== $request->name) {
            $editedProductsAmount += $this->tag->getEditedProductsAmount($request->id);
        }
        if ($tag) {
            ChangesLog::insert([
                'ids' => $tag->id,
                'user_id' => backpack_user()->id,
                'table_name' => 'tags'
            ]);
        }

        return ['count' => $editedProductsAmount,
                'id' => $request->id,
                'table' => 'tags'];
    }

    public function update(UpdateRequest $request)
    {
        try {
            $dirtyFields = $this->crud->getDirty(
                $this->crud,
                $request->only('id', 'name')
            );

            if ( ! empty($dirtyFields)) {
                Command::factory('tags:update '.$request->id.' Tag')
                    ->runInBackground();
            }

            $this->tag->updateTag($request->only('id', 'tag_group_id', 'name', 'url'));
            return response()->json([
                'message' => 'Tag updated successfully!',
            ]);
        }
        catch (\Exception $e) {
            return response()->json([
                'error' => 'Tag was not updated',
            ]);
        }


    }
}
