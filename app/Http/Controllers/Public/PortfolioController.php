<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Core\Support\Seo;
use App\Modules\Portfolio\Models\PortfolioProject;
use App\Support\PublicPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Our Portfolio: only published projects with real content are ever shown (no invented work). */
class PortfolioController extends Controller
{
    public function index(Request $request): Response
    {
        $base = PortfolioProject::query()->displayable();

        $divisionIds = (clone $base)->whereNotNull('business_division_id')->distinct()->pluck('business_division_id');
        $divisions = BusinessDivision::query()->active()->ordered()->whereIn('id', $divisionIds)->with('translations')->get();
        $division = $divisions->firstWhere('slug', $request->query('division'));

        $projects = (clone $base)
            ->when($division, fn ($q) => $q->where('business_division_id', $division->id))
            ->with(['translations', 'division.translations'])->withCount('images')
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('event_date')->orderByDesc('id')
            ->paginate(9)->withQueryString()
            ->through(fn (PortfolioProject $p) => PublicPresenter::project($p));

        return Inertia::render('Public/Portfolio/Index', [
            'projects' => $projects,
            'filters' => [
                'divisions' => $divisions->map(fn ($d) => ['slug' => $d->slug, 'name' => $d->translate('name')])->values(),
                'active' => $division?->slug,
            ],
            'seo' => Seo::make()
                ->title(__('Our Portfolio'))
                ->description(__('Selected events, entertainment and education programmes coordinated by Mega Inspire.'))
                ->canonical($projects->currentPage() > 1 ? $request->fullUrlWithQuery(['page' => $projects->currentPage()]) : $request->fullUrlWithoutQuery(['page']))
                ->toArray(),
        ]);
    }

    public function show(string $slug): Response
    {
        $project = PortfolioProject::query()->displayable()->where('slug', $slug)
            ->with(['translations', 'division.translations', 'images'])->firstOrFail();

        $related = PortfolioProject::query()->displayable()->whereKeyNot($project->id)
            ->when($project->business_division_id, fn ($q, $id) => $q->orderByRaw('(business_division_id = ?) desc', [$id]))
            ->with(['translations', 'division.translations'])->withCount('images')
            ->orderByDesc('event_date')->limit(3)->get();

        $data = PublicPresenter::projectDetail($project);

        return Inertia::render('Public/Portfolio/Show', [
            'project' => $data,
            'related' => $related->map(fn ($p) => PublicPresenter::project($p))->values(),
            'seo' => Seo::make()
                ->title($project->seo_title ?: $data['title'])
                ->description($project->seo_description ?: ($data['summary'] ?: $data['description']))
                ->image($project->cover_image_path)
                ->type('article')
                ->schema(array_filter([
                    '@context' => 'https://schema.org',
                    '@type' => 'CreativeWork',
                    'name' => $data['title'],
                    'description' => $data['summary'],
                    'image' => $data['image'],
                    'dateCreated' => $project->event_date?->toDateString(),
                    'locationCreated' => $project->location ? ['@type' => 'Place', 'name' => $project->location] : null,
                    'creator' => ['@type' => 'Organization', 'name' => 'Mega Inspire Enterprise'],
                ]))
                ->toArray(),
        ]);
    }
}
