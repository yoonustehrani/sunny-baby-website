<?php

namespace App\Livewire;

use App\Traits\LoginMethods;
use Livewire\Component;

class LoginModal extends Component
{
    use LoginMethods;

    public bool $redirect = false;
    
    public function render()
    {
        return view('livewire.login-modal');
    }
}
