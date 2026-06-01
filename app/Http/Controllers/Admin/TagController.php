<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Command;
use App\Models\Product;
use App\Models\Tag;
use App\Models\TagGroup;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class TagController extends Controller
{
    public function index()
    {
        $tags = Tag::getUniqueTags()
            ->map(function ($tag) {
                return [
                    'value' => $tag->id,
                    'label' => $tag->name
                ];
            })
            ->toArray();

        $tagGroups = TagGroup::select('id', 'name')->get();
        $tagGroups = $tagGroups->map(function ($tagGroup) {
            return [
                'value' => strval($tagGroup->id),
                'label' => $tagGroup->name
            ];
        })->toArray();

        return response()->json([
            'tags' => $tags,
            'tagGroups' => $tagGroups
        ]);
    }

    public function getProducts(Request $request)
    {
        if (isset($request->all()['params']) && !$request->all()['params']['withoutTag']) {
            $params = $request->all()['params'];
            $products = Product::productListByTagId(
                $params['tagId'],
                $params['limit'],
                ($params['page'] - 1),
                $params['vendorId'],
                $params['departmentId'],
                $params['productName'],
                $params['availability'],
                $params['classId']
            );
            return response()->json([
                'products' => $products,
            ]);
        } else {
            $params = $request->all()['params'];
            $products = Product::productListByTagId(
                $params['tagId'],
                $params['limit'],
                ($params['page'] - 1),
                $params['vendorId'],
                $params['departmentId'],
                $params['productName'],
                $params['availability'],
                $params['classId'],
                true
            );
            return response()->json([
                'productsWithoutTag' => $products,
            ]);
        }
    }

    public function getFilter(Request $request)
    {
        $filterParams = $request->all()['filterParams'];
        $filterValues = Product::getUniqueValueByTagId($filterParams['tagId'], $filterParams['filterName'], $filterParams['withoutTag']);
        return response()->json([
            $filterParams['filterName'] => $filterValues
        ]);
    }

    public function deleteTag(Request $request)
    {
        $productsClsvenstys = $request->get('productClsvenstys');
        $deleteAll = $request->get('deleteAll');
        $params = $request->all()['params'];
        [ 'tagId' => $tagId, 'vendorId' => $vendorId, 'departmentId' => $departmentId, 'productName' => $productName, 'classId' => $classId] = $params;
        if ($deleteAll) {
            $productsClsvenstys = Product::productListByTagId($tagId, 1000000, 0, $vendorId, $departmentId, $productName, $classId)->pluck('id');
        }
        $result = Product::deleteTagInProducts($tagId, $productsClsvenstys, $deleteAll);

        if ($result) {
            $productIds = Product::select('id')->whereIn('clsvensty', $productsClsvenstys)->pluck('id')->toArray();
            Command::factory('products:fill-in-tags-by-clsvenstyclr ' . implode(',', $productIds))
                ->runInBackground();
            return response()->json([
                'message' => 'Tags removed!',
            ]);
        };

        return response()->json([
            'error' => 'Tags not removed.',
        ], 500);
    }

    public function addTag(Request $request)
    {
        $productsClsvenstys = $request->get('productClsvenstys');
        $addAll = $request->get('addAll');
        $params = $request->all()['params'];
        [ 'tagId' => $tagId, 'vendorId' => $vendorId, 'departmentId' => $departmentId, 'productName' => $productName, 'classId' => $classId] = $params;
        if ($addAll) {
            $productsClsvenstys = Product::productListByTagId($tagId, 1000000, 0, $vendorId, $departmentId, $productName, $classId, true)->pluck('id');
        }
        $products = Product::select('id', 'clsvensty', 'clsvenstyclr')->whereIn('clsvensty', $productsClsvenstys)->get();
        $productIds = $products->pluck('id')->toArray();
        $rows = [];
        foreach ($productIds as $productId) {
            $rows[] = [
                'product_id' => $productId,
                'tag_id'     => $tagId,
            ];
        }
        $result = DB::table('product_tags')->insert($rows);

        if ($result) {
            Command::factory('products:fill-in-tags-by-clsvenstyclr ' . implode(',', $productIds))
                ->runInBackground();
            return response()->json([
                'message' => 'Tags added!',
            ]);
        };

        return response()->json([
            'error' => 'Tags not added.',
        ], 500);
    }

    public function createTag(Request $request)
    {
        $result = Tag::insert([
            'tag_group_id' => $tag_group_id,
            'name' => $name,
            'url' => $url
        ] = $request->get('data'));

        if ($result) {
            return response()->json([
                'message' => 'Tag created',
            ]);
        };
        return response()->json([
            'error' => 'Tag not created.',
        ], 500);
    }

    public function createTagGroup(Request $request)
    {
        $data = $request->get('data');
        $result = TagGroup::insert([
            'company_id' => '01',
            'name' => $data['name'],
        ]);

        if ($result) {
            return response()->json([
                'message' => 'Tag Group Created',
            ]);
        };
        return response()->json([
            'error' => 'Tag Group Not Created.',
        ], 500);
    }

    private function updateTagsForProducts($products, $tags) {
        foreach ($products as $product) {
            if ($product->tags !== $tags[$product->clsvenstyclr]) {
                $product->update([
                    'tags' => $tags[$product->clsvenstyclr],
                ]);
            }
        }
    }

    public function autocomplete(Request $request)
    {
        $tags = Tag::from('tags as t')
            ->distinct()
            ->selectRaw("
                ifnull(group_concat(concat(concat(tg.name,\"_\"),t.name)),'error_tag needed') name,
                t.id
            ")
            ->join('tag_groups as tg', 'tg.id', '=', 't.tag_group_id')
            ->where('t.name', 'like', "%{$request['query']}%")
            ->where('tg.company_id', $request['company_id'])
            ->groupBy('t.id')
            ->take(10)
            ->get()
            ->map(function ($tag) {
                if (strpos($tag->name, 'Season_') !== false) {
                    $tag->name = str_replace('Season_', '__season_', $tag->name);
                }
                if (strpos($tag->name, 'Collection_') !== false) {
                    $tag->name = str_replace('Collection_', '__collection_', $tag->name);
                }
                return [
                    'value' => $tag->name,
                    'data' => $tag->id
                ];
            })
            ->toArray();
        return response()->json([
            "suggestions" => $tags,
        ]);
    }
}
