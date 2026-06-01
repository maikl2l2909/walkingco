<?php

namespace App\Http\Controllers\Api;

use App\Helpers\Command;
use App\Models\AddonGroup;
use App\Models\Image;
use App\Models\Product;
use App\Services\Logger\Addons as Logger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AddonsGroupController extends Controller
{
    public function index()
    {
        $groups = AddonGroup::with('products')->get();

        foreach ($groups as $group) {
            $group->quantity = $group->products->count();
        }

        return response($groups);
    }

    public function getAddon(Request $request, Logger $log)
    {
        try {
            $addon = Product::getAddon($request->get('clsvenstyclr'));

            foreach ($addon as $item) {
                $item->image = Image::getImageLink(['image_1' => $item->image], 'image_1');
            }

            return response($addon);
        } catch (\Exception $exception) {
        	$log->error($exception->getMessage());

        	return response([
        	    'error' => 'Getting add on failed'
            ], 500);
        }

    }

    public function store(Request $request, Logger $log)
    {
        try {
            $validatedData = $request->validate([
                'name' => 'required|string|min:3',
                'productIds' => 'required|array|min:1',
            ]);

            /** @var AddonGroup $addonGroup */
            $addonGroup = AddonGroup::query()->create([
                'name' => $validatedData['name'],
                'heading' => $request->get('heading') ?? '',
            ]);
            $addonGroup->products()->attach($validatedData['productIds']);

            Command::factory('addons:update-collection')->runInBackground();

            return response([
                'message' => 'Add On Group created!'
            ]);
        } catch (\Exception $exception) {
        	$log->error($exception->getMessage());

        	return response([
        	    'error' => $exception->getMessage(),
            ], 500);
        }
    }

    public function edit($id, Logger $log)
    {
        try {
            $addons = AddonGroup::getGroup($id);

            foreach ($addons as $item) {
                $item->image = Image::getImageLink(['image_1' => $item->image], 'image_1');
            }

            if (count($addons) === 0) {
                throw new \Exception('Add on group not found. Id: ' . $id);
            }

            return response([
                'name' => $addons->first()->name,
                'heading' => $addons->first()->getHeading(),
                'items' => $addons,
            ]);
        } catch (\Exception $exception) {
        	$log->error($exception->getMessage());

        	return response([
        	    'error' => $exception->getMessage(),
            ], 500);
        }
    }

    public function update($id, Request $request, Logger $log)
    {
        try {
            /** @var AddonGroup $group */
            $group = AddonGroup::query()->findOrFail($id);

            if ($group->getName() !== $request->get('name')) {
                $group->setName($request->get('name'));
            }

            $group->setHeading($request->get('heading') ?? '');

            $currentAddonIds = $group->products()->get()->pluck('id')->toArray();

            $idsToDelete = array_diff($currentAddonIds, $request->get('productIds'));
            if (!empty($idsToDelete)) {
                $group->products()->detach($idsToDelete);
            }

            $idsToAdd = array_diff($request->get('productIds'), $currentAddonIds);
            if (!empty($idsToAdd)) {
                $group->products()->attach($idsToAdd);
            }

            if (!empty($group->getDirty()) || !empty($idsToDelete) || !empty($idsToAdd)) {
                $group->setUpdatedAt(Carbon::now())->save();
            }

            Command::factory('addons:update-collection')->runInBackground();

            return response([
                'message' => 'Add on group updated'
            ]);
        } catch (\Exception $exception) {
        	$log->error($exception->getMessage());
        	return response([
        	    'error' => $exception->getMessage(),
            ], 500);
        }
    }

    public function delete($id, Logger $log)
    {
        try {
            /** @var AddonGroup $group */
            $group = AddonGroup::query()->findOrFail($id);
            $group->delete();

            return response([
                'message' => 'Add ons group deleted'
            ]);
        } catch (\Exception $exception) {
        	$log->error($exception->getMessage());
        	return response([
        	    'error' => $exception->getMessage(),
            ], 500);
        }
    }
}
