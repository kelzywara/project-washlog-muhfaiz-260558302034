<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class LogoutButton extends Component
{
    public function logout(): void
    {
        abort_unless(Auth::check(), 403);

        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
        $this->dispatch('washlog-session-changed');

        $this->redirect(route('login'), navigate: false);
    }

    public function render(): View
    {
        return view('livewire.auth.logout-button');
    }
}
