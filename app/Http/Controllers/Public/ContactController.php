<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreContactMessageRequest;
use App\Models\User;
use App\Modules\Core\Services\SettingsRepository;
use App\Modules\Core\Support\Seo;
use App\Modules\Core\Support\SpamGuard;
use App\Modules\Crm\Enums\ContactMessageStatus;
use App\Modules\Crm\Models\ContactMessage;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function create(SettingsRepository $settings): Response
    {
        return Inertia::render('Public/Contact', [
            'formToken' => SpamGuard::token(),
            'mapUrl' => $settings->get('contact.map_url'),
            'seo' => Seo::make()
                ->title(__('Contact Us'))
                ->description(__('Contact Mega Inspire about events, entertainment, education and digital event solutions in Malaysia.'))
                ->toArray(),
        ]);
    }

    public function store(StoreContactMessageRequest $request): RedirectResponse
    {
        $message = ContactMessage::query()->create([
            ...$request->safe()->only(['name', 'email', 'phone', 'subject', 'message']),
            'status' => ContactMessageStatus::New,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
        ]);

        $recipients = User::query()->where('is_active', true)->permission('contact_messages.manage')->get();
        if ($recipients->isNotEmpty()) {
            FilamentNotification::make()
                ->title(__('New contact message'))
                ->body(Str::limit($message->name.': '.($message->subject ?: $message->message), 120))
                ->icon('heroicon-o-envelope')
                ->sendToDatabase($recipients);
        }

        return back()->with('success', __('Thank you — your message has been sent. Our team will reply as soon as possible.'));
    }
}
