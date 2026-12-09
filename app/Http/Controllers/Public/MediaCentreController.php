<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Modules\Cms\Models\MediaPost;
use App\Modules\Core\Support\Seo;
use App\Support\PublicPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Media Centre: news, announcements, articles, videos and galleries published in InspireONE. */
class MediaCentreController extends Controller
{
    /** Types shown publicly, in filter order (keys match MediaPostResource::TYPES). */
    public const TYPES = ['news', 'announcement', 'article', 'video', 'gallery'];

    public function index(Request $request): Response
    {
        $base = MediaPost::query()->published();

        $available = (clone $base)->distinct()->pluck('type')->all();
        $types = array_values(array_intersect(self::TYPES, $available));
        $type = in_array($request->query('type'), $types, true) ? $request->query('type') : null;

        $posts = (clone $base)
            ->when($type, fn ($query) => $query->where('type', $type))
            ->with('translations')->latestFirst()
            ->paginate(9)->withQueryString()
            ->through(fn (MediaPost $post) => PublicPresenter::mediaPost($post));

        return Inertia::render('Public/Media/Index', [
            'posts' => $posts,
            'filters' => ['types' => $types, 'active' => $type],
            'seo' => Seo::make()
                ->title(__('Media Centre'))
                ->description(__('News, announcements and stories from Mega Inspire across events, entertainment and education.'))
                ->canonical($posts->currentPage() > 1 ? $request->fullUrlWithQuery(['page' => $posts->currentPage()]) : $request->fullUrlWithoutQuery(['page', 'type']))
                ->toArray(),
        ]);
    }

    public function show(string $slug): Response
    {
        $post = MediaPost::query()->published()->where('slug', $slug)->with('translations')->firstOrFail();

        $related = MediaPost::query()->published()->whereKeyNot($post->id)
            ->orderByRaw('(type = ?) desc', [$post->type])
            ->with('translations')->latestFirst()->limit(3)->get();

        $data = PublicPresenter::mediaPostDetail($post);

        return Inertia::render('Public/Media/Show', [
            'post' => $data,
            'related' => $related->map(fn (MediaPost $p) => PublicPresenter::mediaPost($p))->values(),
            'seo' => Seo::make()
                ->title($post->seo_title ?: $data['title'])
                ->description($post->seo_description ?: $data['excerpt'])
                ->image($post->cover_image_path)
                ->type('article')
                ->schema(array_filter([
                    '@context' => 'https://schema.org',
                    '@type' => 'NewsArticle',
                    'headline' => $data['title'],
                    'description' => $data['excerpt'],
                    'image' => $data['image'],
                    'datePublished' => ($post->published_at ?? $post->created_at)?->toIso8601String(),
                    'dateModified' => $post->updated_at?->toIso8601String(),
                    'publisher' => ['@type' => 'Organization', 'name' => 'Mega Inspire Enterprise'],
                ]))
                ->toArray(),
        ]);
    }
}
