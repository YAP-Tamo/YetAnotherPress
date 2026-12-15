<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\PostRevision;
use App\Models\SecurityLog;
use App\Models\SiteSetting;
use App\Models\Tag;
use App\Services\DiscordNotifier;
use App\Services\GrowthService;
use App\Services\SafeMarkdown;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PostApiController extends Controller
{
    public function me(Request $request)
    {
        $token = $request->attributes->get('api_token');
        $user = $request->user();

        return response()->json([
            'ok' => true,
            'site' => [
                'title' => SiteSetting::getValue('site_title', 'RetroPC Lab'),
                'tagline' => SiteSetting::getValue('site_tagline', ''),
                'url' => url('/'),
            ],
            'token' => [
                'id' => $token->id,
                'name' => $token->name,
                'scopes' => $token->scopes,
                'expires_at' => $token->expires_at?->toIso8601String(),
            ],
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ],
        ]);
    }

    public function index(Request $request)
    {
        $perPage = max(1, min(50, (int) $request->query('per_page', 15)));
        $type = $request->query('type', 'post');
        $status = $request->query('status');
        $categorySlug = $request->query('category_slug');
        $q = trim((string) $request->query('q', ''));

        $posts = Post::query()
            ->when(in_array($type, ['post', 'page'], true), fn ($qr) => $qr->where('type', $type))
            ->when(in_array($status, ['draft', 'published', 'scheduled'], true), fn ($qr) => $qr->where('status', $status))
            ->when($categorySlug, fn ($qr) => $qr->whereHas('category', fn ($c) => $c->where('slug', $categorySlug)))
            ->when($q !== '', function ($qr) use ($q) {
                $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
                $qr->where(fn ($sub) => $sub->where('title', 'like', $like)->orWhere('content_md', 'like', $like));
            })
            ->with(['category', 'tags', 'user'])
            ->latest('updated_at')
            ->paginate($perPage);

        return response()->json([
            'ok' => true,
            'data' => $posts->getCollection()->map(fn (Post $p) => $this->formatPost($p, false))->values(),
            'meta' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'per_page' => $posts->perPage(),
                'total' => $posts->total(),
            ],
        ]);
    }

    public function show(Post $post)
    {
        $post->load(['category', 'tags', 'user']);
        return response()->json([
            'ok' => true,
            'data' => $this->formatPost($post, true),
        ]);
    }

    public function store(Request $request)
    {
        $token = $request->attributes->get('api_token');

        $data = $request->validate([
            'type' => ['nullable', 'in:post,page'],
            'source_lang' => ['nullable', 'in:' . implode(',', TranslationService::supportedCodes())],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:200'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'category_slug' => ['nullable', 'string', 'max:120'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content_md' => ['required', 'string'],
            'featured_image' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:draft,published,scheduled'],
            'published_at' => ['nullable', 'date'],
            'is_pinned' => ['nullable', 'boolean'],
            'allow_comments' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:80'],
        ]);

        $status = $data['status'] ?? 'draft';
        if (in_array($status, ['published', 'scheduled'], true) && !$token->hasScope('posts:publish')) {
            return response()->json([
                'ok' => false,
                'error' => 'Publishing requires the posts:publish scope. Use status="draft" or grant posts:publish.',
            ], 403);
        }

        $categoryId = $data['category_id'] ?? null;
        if (!$categoryId && !empty($data['category_slug'])) {
            $categoryId = Category::where('slug', $data['category_slug'])->value('id');
        }

        $type = $data['type'] ?? 'post';
        $post = Post::create([
            'user_id' => $request->user()->id,
            'type' => $type,
            'source_lang' => $data['source_lang'] ?? TranslationService::DEFAULT_LANG,
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($data['slug'] ?? $data['title']),
            'category_id' => $type === 'post' ? $categoryId : null,
            'excerpt' => $data['excerpt'] ?? null,
            'content_md' => $data['content_md'],
            'content_html' => SafeMarkdown::toHtml($data['content_md']),
            'featured_image' => $data['featured_image'] ?? null,
            'status' => $status,
            'published_at' => $data['published_at'] ?? ($status === 'published' ? now() : null),
            'is_pinned' => (bool) ($data['is_pinned'] ?? false),
            'allow_comments' => (bool) ($data['allow_comments'] ?? true),
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
        ]);

        if (!empty($data['tags'])) {
            $this->syncTagNames($post, $data['tags']);
        }

        PostRevision::create([
            'post_id' => $post->id,
            'user_id' => $request->user()->id,
            'title' => $post->title,
            'content_md' => $post->content_md,
            'created_at' => now(),
        ]);

        SecurityLog::record('api_post_create', 'info', [
            'token_id' => $token->id,
            'token_name' => $token->name,
            'post_id' => $post->id,
            'status' => $post->status,
        ]);

        $tokenName = $token->name;
        app()->terminating(function () use ($post, $tokenName) {
            DiscordNotifier::notifyApiPost($post, $post->status === 'published' ? '新規公開' : '下書き作成', $tokenName);
        });
        if ($post->status === 'published') {
            GrowthService::onPostPublished($post);
        }

        $post->load(['category', 'tags', 'user']);

        return response()->json([
            'ok' => true,
            'data' => $this->formatPost($post, true),
        ], 201);
    }

    public function update(Request $request, Post $post)
    {
        $token = $request->attributes->get('api_token');

        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:200'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'category_slug' => ['sometimes', 'nullable', 'string', 'max:120'],
            'excerpt' => ['sometimes', 'nullable', 'string', 'max:500'],
            'content_md' => ['sometimes', 'required', 'string'],
            'featured_image' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'in:draft,published,scheduled'],
            'published_at' => ['sometimes', 'nullable', 'date'],
            'is_pinned' => ['sometimes', 'boolean'],
            'allow_comments' => ['sometimes', 'boolean'],
            'meta_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'meta_description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['string', 'max:80'],
        ]);

        if (isset($data['status']) && in_array($data['status'], ['published', 'scheduled'], true) && !$token->hasScope('posts:publish')) {
            return response()->json([
                'ok' => false,
                'error' => 'Publishing requires the posts:publish scope.',
            ], 403);
        }

        $origTitle = $post->title;
        $origMd = $post->content_md;

        if (array_key_exists('category_slug', $data) && !array_key_exists('category_id', $data)) {
            $data['category_id'] = $data['category_slug']
                ? Category::where('slug', $data['category_slug'])->value('id')
                : null;
        }
        unset($data['category_slug']);

        if (isset($data['content_md'])) {
            $data['content_html'] = SafeMarkdown::toHtml($data['content_md']);
        }
        if (array_key_exists('slug', $data)) {
            $data['slug'] = $this->uniqueSlug($data['slug'] ?: ($data['title'] ?? $post->title), $post->id);
        }
        if (($data['status'] ?? null) === 'published' && empty($data['published_at']) && !$post->published_at) {
            $data['published_at'] = now();
        }

        $tags = $data['tags'] ?? null;
        unset($data['tags']);

        $post->update($data);

        if (is_array($tags)) {
            $this->syncTagNames($post, $tags);
        }

        if ($post->title !== $origTitle || $post->content_md !== $origMd) {
            PostRevision::create([
                'post_id' => $post->id,
                'user_id' => $request->user()->id,
                'title' => $post->title,
                'content_md' => $post->content_md,
                'created_at' => now(),
            ]);
        }

        SecurityLog::record('api_post_update', 'info', [
            'token_id' => $token->id,
            'token_name' => $token->name,
            'post_id' => $post->id,
            'status' => $post->status,
        ]);

        $post->load(['category', 'tags', 'user']);

        return response()->json([
            'ok' => true,
            'data' => $this->formatPost($post, true),
        ]);
    }

    public function destroy(Request $request, Post $post)
    {
        $token = $request->attributes->get('api_token');
        $title = $post->title;
        $id = $post->id;
        $post->delete();

        SecurityLog::record('api_post_delete', 'warning', [
            'token_id' => $token->id,
            'token_name' => $token->name,
            'post_id' => $id,
            'title' => $title,
        ]);

        return response()->json(['ok' => true, 'deleted_id' => $id]);
    }

    public function languages()
    {
        return response()->json([
            'ok' => true,
            'default_lang' => TranslationService::DEFAULT_LANG,
            'languages' => array_values(TranslationService::LANGUAGES),
        ]);
    }

    public function translate(Request $request, Post $post)
    {
        $data = $request->validate([
            'langs' => ['required', 'array', 'min:1'],
            'langs.*' => ['string'],
        ]);

        $targets = in_array('all', $data['langs'], true)
            ? array_values(array_diff(TranslationService::supportedCodes(), [$post->source_lang ?: 'ja']))
            : array_values(array_intersect($data['langs'], TranslationService::supportedCodes()));

        $results = [];
        foreach ($targets as $lang) {
            $results[$lang] = TranslationService::translatePost($post, $lang);
        }

        return response()->json([
            'ok' => true,
            'post_id' => $post->id,
            'source_lang' => $post->source_lang ?: 'ja',
            'results' => $results,
        ]);
    }

    private function formatPost(Post $post, bool $includeBody): array
    {
        $url = $post->type === 'page'
            ? route('blog.page', $post->slug)
            : route('blog.post', $post->slug);

        $item = [
            'id' => $post->id,
            'type' => $post->type,
            'title' => $post->title,
            'slug' => $post->slug,
            'status' => $post->status,
            'url' => $url,
            'admin_edit_url' => route('admin.posts.edit', $post),
            'excerpt' => $post->excerpt,
            'featured_image' => $post->featured_image,
            'is_pinned' => (bool) $post->is_pinned,
            'allow_comments' => (bool) $post->allow_comments,
            'view_count' => (int) $post->view_count,
            'category' => $post->category ? [
                'id' => $post->category->id,
                'name' => $post->category->name,
                'slug' => $post->category->slug,
            ] : null,
            'tags' => $post->tags->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'slug' => $t->slug])->values(),
            'published_at' => $post->published_at?->toIso8601String(),
            'updated_at' => $post->updated_at?->toIso8601String(),
        ];

        if ($includeBody) {
            $item['content_md'] = $post->content_md;
            $item['meta_title'] = $post->meta_title;
            $item['meta_description'] = $post->meta_description;
        }

        return $item;
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);
        if ($base === '') {
            $base = 'post-' . now()->format('Ymd-His');
        }
        $slug = $base;
        $i = 2;
        while (Post::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    private function syncTagNames(Post $post, array $tagNames): void
    {
        $ids = [];
        foreach (array_filter(array_map('trim', $tagNames)) as $name) {
            $slug = Str::slug($name) ?: 'tag-' . substr(md5($name), 0, 8);
            $tag = Tag::firstOrCreate(['slug' => $slug], ['name' => mb_substr($name, 0, 80)]);
            $ids[] = $tag->id;
        }
        $post->tags()->sync(array_unique($ids));
    }
}
