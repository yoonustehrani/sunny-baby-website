<?php

namespace App\Filament\Resources\Features\Schemas;

use App\Enums\OptionContentType;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{Select, TextInput, Toggle};

class FeatureForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('label')->label('عنوان')->required(),
                Select::make('option_content_type')->label('نوع محتوای متغیرها')
                    ->options(OptionContentType::class)
                    ->required(),
                Toggle::make('can_be_filtered')->label('استفاده در فیلترهای فروشگاه')
                    ->belowContent('وقتی فعال باشد از این ویژگی به عنوان فیلتر در صفحه فروشگاه استفاده می شود.')
            ]);
    }
}
