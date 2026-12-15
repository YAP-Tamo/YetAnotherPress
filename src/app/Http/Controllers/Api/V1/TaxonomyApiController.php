<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TaxonomyApiController extends Controller
{
    public function categories()
    {
        $cats = Category::withCount(['posts' => fn ($q) => $q->articles()->published()])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'description' => $c->description,
                'sort_order' => $c->sort_order,
                'published_posts_count' => $c->posts_count,
            ]);

        return response()->json(['ok' => true, 'data' => $cats]);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $slug = Str::slug($data['slug'] ?? $data['name']) ?: ('cat-' . substr(md5($data['name']), 0, 8));
        $cat = Category::firstOrCreate(
            ['slug' => $slug],
            [
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'sort_order' => (int) ($data['sort_order'] ?? 10),
            ]
        );

        return response()->json(['ok' => true, 'data' => $cat], 201);
    }

    public function tags()
    {
        $tags = Tag::withCount(['posts' => fn ($q) => $q->articles()->published()])
            ->orderBy('name')
            ->get()
            ->map(fn (Tag $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'slug' => $t->slug,
                'published_posts_count' => $t->posts_count,
            ]);

        return response()->json(['ok' => true, 'data' => $tags]);
    }

    public function storeTag(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['nullable', 'string', 'max:100'],
        ]);

        $slug = Str::slug($data['slug'] ?? $data['name']) ?: ('tag-' . substr(md5($data['name']), 0, 8));
        $tag = Tag::firstOrCreate(['slug' => $slug], ['name' => $data['name']]);

        return response()->json(['ok' => true, 'data' => $tag], 201);
    }
}
