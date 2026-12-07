<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Modules\Core\Support\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Temporary landing for navigation items whose full functionality is delivered in a later
 * Phase 1 step (inquiry form, partner registration, portfolio, events, contact, client portal).
 * Each route is replaced by its real controller when that step is completed — see TASKS.md.
 */
class UpcomingFeatureController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $feature = $request->route()->defaults['feature'];

        $copy = [
            'proposal' => [__('Get a Proposal'), __('Our online proposal request form is being finalised. In the meantime, please reach us directly and a consultant will respond.')],
            'contact' => [__('Contact Us'), __('Speak with our team about your next event, entertainment experience or learning programme.')],
            'partner' => [__('Become a Partner'), __('Online partner registration opens soon. Service providers may contact us directly to express interest.')],
            'partner_network' => [__('Partner Network'), __('Mega Inspire works with a network of vendors, suppliers, production companies, trainers, talents, emcees and event crew across Malaysia.')],
            'portfolio' => [__('Our Portfolio'), __('Our project portfolio will be published here.')],
            'events' => [__('Upcoming Events'), __('Our full events calendar will be published here.')],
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
