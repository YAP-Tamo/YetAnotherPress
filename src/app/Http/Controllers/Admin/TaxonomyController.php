<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\SecurityLog;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TaxonomyController extends Controller
{
    public function index()
    {
        return view('admin.taxonomy.index', [
            'categories' => Category::withCount('posts')->orderBy('sort_order')->get(),
            'tags' => Tag::withCount('posts')->orderBy('name')->get(),
        ]);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $slug = Str::slug($data['slug'] ?: $data['name']) ?: 'cat-' . substr(md5($data['name']), 0, 8);
        $base = $slug;
        $i = 2;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        Category::create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        SecurityLog::record('admin_action', 'info', ['action' => 'category_create', 'name' => $data['name']]);
        return back()->with('status', __('カテゴリーを追加しました。'));
    }

    public function destroyCategory(Category $category)
    {
        $name = $category->name;
        $category->delete();
        SecurityLog::record('admin_action', 'info', ['action' => 'category_delete', 'name' => $name]);
        return back()->with('status', __('カテゴリーを削除しました。'));
    }

    public function storeTag(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['nullable', 'string', 'max:100'],
        ]);

        $slug = Str::slug($data['slug'] ?: $data['name']) ?: 'tag-' . substr(md5($data['name']), 0, 8);
        Tag::firstOrCreate(['slug' => $slug], ['name' => $data['name']]);

        return back()->with('status', __('タグを追加しました。'));
    }

    public function destroyTag(Tag $tag)
    {
        $tag->delete();
        return back()->with('status', __('タグを削除しました。'));
    }
}
