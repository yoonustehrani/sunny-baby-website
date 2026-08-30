<?php

namespace App\Livewire\Sections;

use App\Enums\ProductType;
use App\Livewire\Forms\CreateReviewForm;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;
use Livewire\WithPagination;
use Override;

class ProductReviews extends Component
{
    use WithPagination;

    public CreateReviewForm $form;

    public Product $product;

    public ?int $reviewId = null;

    public function sendReview()
    {
        $this->form->validate($this->getRules());
        
        $reviewKey = 'submit-reviews:' . Auth::id();
        $productReviewkey = 'submit-product-review:' . Auth::id() . '@product:' . $this->product->getKey();

        $limiters = [
            $reviewKey => 3,
            $productReviewkey => 1
        ];

        $oneDay = 86400;

        foreach ($limiters as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $secondsLeft = RateLimiter::availableIn($key);
                $humanReadableTime = now()->addSeconds($secondsLeft)
                    ->diffForHumans();

                $this->addError('form.comment', "درخواست شما بیش از حد معین شده است. می‌توانید {$humanReadableTime} تلاش کنید.");
                return;
            }
        }
        
        $isBuyer = $this->isBuyer();

        $this->reviewId = Auth::user()->reviews()->save(new Review([
            'product_id' => $this->product->getKey(),
            'name' => $this->form->name,
            'comment' => $this->form->comment,
            'rating' => $isBuyer ? $this->form->rating : null,
            'is_buyer' => $isBuyer
        ]))->getKey();

        foreach ($limiters as $key => $maxAttempts) {
            RateLimiter::hit($key, $oneDay);
        }
    }


    #[Override]
    public function getRules()
    {
        $rules = [
            'comment' => 'required|min:3|max:1000',
            'name' => 'required|min:2|max:80',
        ];
        if ($this->isBuyer()) {
            $rules['rating'] = 'required|int|min:1|max:5';
        }
        return $rules;
    }

    protected function isBuyer()
    {
        $ids = [$this->product->getKey()];
        if ($this->product->type === ProductType::VARIABLE) {
            $ids = $this->product->variants()->pluck('id');
        }
        if (! Auth::check()) {
            return false;
        }
        return Auth::user()->orders()->whereHas('items', fn($q) => $q->paid()->whereIn('product_id', $ids))->exists();
    }

    public function render()
    {
        if (!$this->product->reviews_allowed) {
            return '<div></div>';
        }
        $reviews = $this->product->reviews()->approved()->paginate(10, pageName: 'reviews_page');
        $isBuyer = $this->isBuyer();
        return view('livewire.sections.product-reviews', compact('reviews', 'isBuyer'));
    }
}
