<?php

namespace App\Livewire\Forms;

use Livewire\Attributes\Validate;
use Livewire\Form;
use Override;

class CreateReviewForm extends Form
{
    public string $comment = '';
    public string $name = '';
    public int $rating = 0;
}
