<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Override;

class AffiliateCommission extends Model
{
    // #[Override]
    // protected function casts()
    // {
    //     return [
    //         'start_date' => 'date',
    //         'end_date' => 'date',
    //     ];
    // }

    #[Override]
    public function getFillable()
    {
        return [
            'user_id', 'start_date', 'end_date', 'amount', 'extras', 'notes'
        ];
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
