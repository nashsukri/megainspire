<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Core\Support\Seo;
use App\Support\PublicPresenter;
use Inertia\Inertia;
use Inertia\Response;

class SolutionController extends Controller
{
    public function index(): Response
    {
        $divisions = BusinessDivision::query()->active()->ordered()
            ->with(['translations', 'services' => fn ($q) => $q->active()->with('translations')])
            ->get();

        return Inertia::render('Public/Solutions/Index', [
            'divisions' => $divisions->map(fn ($d) => PublicPresenter::division($d) + ['type' => $d->type->value])->values(),
            'seo' => Seo::make()
                ->title(__('Our Solutions'))
                ->description(__('Integrated solutions across Events, Entertainment and Education, supported by Digital Event Solutions.'))
                ->toArray(),
        ]);
    }

    public function show(BusinessDivision $division): Response
    {
        abort_unless($division->is_active, 404);

        $division->load(['translations', 'services' => fn ($q) => $q->active()->with('translations')]);

        $others = BusinessDivision::query()->active()->ordered()->whereKeyNot($division->getKey())->with('translations')->get();

        return Inertia::render('Public/Solutions/Show', [
            'division' => PublicPresenter::division($division) + [
                'description' => $division->translate('description'),
                'type' => $division->type->value,
            ],
            'others' => $others->map(fn ($d) => PublicPresenter::division($d))->values(),
            'seo' => Seo::make()
                ->title($division->translate('seo_title') ? str($division->translate('seo_title'))->before(' |')->toString() : $division->translate('name'))
                ->description($division->translate('seo_description') ?: $division->translate('summary'))
                ->image($division->image_path)
                ->schema([
                    '@context' => 'https://schema.org',
                    '@type' => 'Service',
                    'name' => $division->translate('name'),
                    'description' => $division->translate('summary'),
                    'provider' => ['@type' => 'Organization', 'name' => 'Mega Inspire Enterprise'],
                    'areaServed' => 'MY',
                    'hasOfferCatalog' => [
                        '@type' => 'OfferCatalog',
                        'name' => $division->translate('name'),
                        'itemListElement' => $division->services->map(fn ($s) => [
                            '@type' => 'Offer',
                            'itemOffered' => ['@type' => 'Service', 'name' => $s->translate('name')],
                        ])->values()->all(),
                    ],
                ])
                ->toArray(),
        ]);
    }
}
