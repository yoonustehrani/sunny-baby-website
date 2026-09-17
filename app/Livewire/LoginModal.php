<?php

namespace App\Livewire;

use App\Traits\LoginMethods;
use Livewire\Component;
use Override;

class LoginModal extends Component
{
    use LoginMethods;

    #[Override]
    protected function getDataForValidation($rules)
    {
        $data = parent::getDataForValidation($rules);
        $data['phone_number'] = english_numbers($data['phone_number']);
        $data['code'] = english_numbers($data['code']);
        return $data;
    }

    public bool $redirect = false;
    
    public function render()
    {
        return view('livewire.login-modal');
    }
}
