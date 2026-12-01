<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::with('children')->whereNull('parent_id')->orderBy('position')->get();

        return CategoryResource::collection($categories);
    }

    public function store(CategoryRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['name']);

        $category = Category::create($data);

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    public function show(Category $category)
    {
        return new CategoryResource($category->load('children'));
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $category->update($request->validated());   // slug tabhi badlega jab bheja jaye

        return new CategoryResource($category->fresh('children'));
    }

    public function destroy(Category $category)
    {
        if ($category->courses()->exists()) {
            return response()->json(['message' => 'Category me courses h, delete nahi ho sakti.'], 409);
        }
        if ($category->children()->exists()) {
            return response()->json(['message' => 'Pehle sub-categories hatao.'], 409);
        }

        $category->delete();

        return response()->noContent();
    }

    private function uniqueSlug(string $base): string
    {
        $slug = Str::slug($base);
        $original = $slug;
        $i = 2;

        while (Category::where('slug', $slug)->exists()) {
            $slug = $original . '-' . $i++;
        }

        return $slug;
    }
}