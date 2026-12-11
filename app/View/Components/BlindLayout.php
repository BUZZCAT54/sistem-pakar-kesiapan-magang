<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class BlindLayout extends Component
{
    public function render(): View
    {
        return view('layouts.blind');
    }
}
