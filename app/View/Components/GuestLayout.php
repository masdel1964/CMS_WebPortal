<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class GuestLayout extends Component
{
    /**
     * Carica il layout condiviso delle pagine di accesso.
     */
    public function render(): View
    {
        return view('layouts.guest');
    }
}
