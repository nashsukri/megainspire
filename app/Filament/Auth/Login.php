<?php

namespace App\Filament\Auth;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Form;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Validation\ValidationException;

/** Filament's login page, with a two-step login that is easier to correct. */
class Login extends BaseLogin
{
    /**
     * A wrong code is cleared. Otherwise it stays in the boxes, and every digit typed over it would send
     * another wrong code, until the limit for guesses is reached.
     */
    #[Exposed]
    public function authenticate(): ?LoginResponse
    {
        try {
            return parent::authenticate();
        } catch (ValidationException $exception) {
            if (filled($this->data['multiFactor']['app']['code'] ?? null)) {
                $this->data['multiFactor']['app']['code'] = null;
            }

            throw $exception;
        }
    }

    /**
     * The browser would refuse a recovery code while the code boxes are empty. The rules are checked here
     * on the server either way.
     */
    #[Unexposed]
    public function getMultiFactorChallengeFormContentComponent(): Component
    {
        /** @var Form $form */
        $form = parent::getMultiFactorChallengeFormContentComponent();

        return $form->extraAttributes(['novalidate' => true]);
    }
}
