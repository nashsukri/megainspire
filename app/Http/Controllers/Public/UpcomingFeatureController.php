<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Modules\Core\Support\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Landing for navigation items whose functionality arrives in a later phase (currently the
 * client portal). The page is noindex and offers direct contact options.
 */
class UpcomingFeatureController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $feature = $request->route()->defaults['feature'];

        $copy = [
            'client_login' => [__('Client Login'), __('A secure client portal for proposals, quotations and event documents is planned for a later phase.')],
        ][$feature];

        return Inertia::render('Public/UpcomingFeature', [
            'feature' => $feature,
            'title' => $copy[0],
            'description' => $copy[1],
            'seo' => Seo::make()->title($copy[0])->description($copy[1])->noindex()->toArray(),
        ]);
    }
}
