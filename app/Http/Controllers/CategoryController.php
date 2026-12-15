<?php

namespace App\Http\Controllers;

use App\Http\Resources\CategoryResource;
use App\Models\Category;

class CategoryController extends Controller
{
    public function getChildrenCategories($parent_id)
    {
        $children = Category::findOrFail($parent_id);
        $childrenCategories = $children->children()->get();

        return response([
            'message' => 'Operation Copleted Successfully',
            'information' => CategoryResource::collection($childrenCategories),
        ], 200);
    }

    public function getParentCategory($children_id)
    {
        $parent = Category::findOrFail($children_id);
        $parentCategory = $parent->parent()->get();

        return response([
            'message' => 'Operation Copleted Successfully',
            'information' => CategoryResource::collection($parentCategory),
        ], 200);
    }
}
