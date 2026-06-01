<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Command;
use App\Models\ChangesLog;
use App\Models\GetDirtyFieldsTrait;
use App\Models\TagGroup;
use Backpack\CRUD\app\Http\Controllers\CrudController;

// VALIDATION: change the requests to match your own file names if you need form validation
use App\Http\Requests\TaggroupRequest as StoreRequest;
use App\Http\Requests\TaggroupRequest as UpdateRequest;
use Backpack\CRUD\CrudPanel;
use Illuminate\Http\Request;

/**
 * Class TaggroupCrudController
 *
 * @package App\Http\Controllers\Admin
 * @property-read CrudPanel $crud
 */
class TaggroupCrudController extends CrudController
{
    use GetDirtyFieldsTrait;

    private $tagGroup;

    public function __construct(TagGroup $tagGroup)
    {
        parent::__construct();
        $this->tagGroup = $tagGroup;
    }

    public function setup()
    {
        /*
        |--------------------------------------------------------------------------
        | CrudPanel Basic Information
        |--------------------------------------------------------------------------
        */
        $this->crud->setModel('App\Models\TagGroup');
        $this->crud->setRoute(config('backpack.base.route_prefix').'/taggroup');
        $this->crud->setEntityNameStrings('taggroup', 'taggroups');

        /*
        |--------------------------------------------------------------------------
        | CrudPanel Configuration
        |--------------------------------------------------------------------------
        */

        // TODO: remove setFromDb() and manually define Fields and Columns
        $this->crud->setFromDb();

        // add asterisk for fields that are required in TaggroupRequest
        $this->crud->setRequiredFields(StoreRequest::class, 'create');
        $this->crud->setRequiredFields(UpdateRequest::class, 'edit');

        $this->addGetDirtyMethod();
    }

    public function store(StoreRequest $request)
    {
        // your additional operations before save here
        $redirect_location = parent::storeCrud($request);
        $tagGroup = TagGroup::where('name', $request->get('name'))
            ->where('company_id', $request->get('company_id'))
            ->first();
        if ($tagGroup) {
            ChangesLog::insert([
                'ids' => $tagGroup->id,
                'user_id' => backpack_user()->id,
                'table_name' => 'tag_groups'
            ]);
        }
        // your additional operations after save here
        // use $this->data['entry'] or $this->crud->entry
        return $redirect_location;
    }

    public function edit($id)
    {

        $this->data['entry'] = $this->crud->getEntry($id);
        $this->data['page'] = 'tag_groups';
        $this->data['crud'] = $this->crud;
        $this->data['saveAction'] = $this->getSaveAction();
        $this->data['fields'] = $this->crud->getUpdateFields($id);
        $this->data['title'] = $this->crud->getTitle() ??
            trans('backpack::crud.edit').' '.$this->crud->entity_name;
        $this->data['id'] = $id;

        return view('vendor.backpack.crud.edit_mapping_table', $this->data);
    }

    public function editedProductsAmount(Request $request)
    {
        $tagGroup = TagGroup::findOrFail($request->id);
        $editedProductsAmount = 0;

        if ($tagGroup->name !== $request->name) {
            $editedProductsAmount += $this->tagGroup->getEditedProductsAmount($request->id, $tagGroup->company_id);
        }
        if ($tagGroup) {
            ChangesLog::insert([
                'ids' => $tagGroup->id,
                'user_id' => backpack_user()->id,
                'table_name' => 'tag_groups'
            ]);
        }

        return [
            'count' => $editedProductsAmount,
            'id'    => $request->id,
            'table' => 'tag-groups',
        ];
    }

    public function update(UpdateRequest $request)
    {
        try {
            $dirtyFields = $this->crud->getDirty(
                $this->crud,
                $request->only('id', 'name')
            );

            if ( ! empty($dirtyFields)) {
                Command::factory('tags:update '.$request->id.' TagGroup')->runInBackground();
            }

            $this->tagGroup->updateTagGroup($request->only('id', 'company_id', 'name'));
            return response()->json([
                'message' => 'Tag Group updated successfully!',
            ]);
        }
        catch (\Exception $e) {
            return response()->json([
                'error' => 'Tag Group was not updated',
            ]);
        }

    }
}
