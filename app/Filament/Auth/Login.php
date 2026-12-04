<?php

namespace App\Filament\Auth;

use Filament\Forms\Components\Component;
use Filament\Forms\Components\Hidden;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Pages\Auth\Login as BaseLogin;

class Login extends BaseLogin
{
    public function mount(): void
    {
        parent::mount();

        $this->form->fill([
            'remember' => true,
        ]);
    }

    public function authenticate(): ?LoginResponse
    {
        $this->data['remember'] = true;

        return parent::authenticate();
    }

    protected function getRememberFormComponent(): Component
    {
        return Hidden::make('remember')->default(true);
    }
}
