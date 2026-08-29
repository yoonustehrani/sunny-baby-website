<?php

namespace App\Filament\Resources\Reviews;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Reviews\Pages\CreateReview;
use App\Filament\Resources\Reviews\Pages\EditReview;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Filament\Resources\Reviews\Schemas\ReviewForm;
use App\Filament\Resources\Reviews\Tables\ReviewsTable;
use App\Filament\Resources\Users\UserResource;
use App\Models\Review;
use App\Traits\TranslatableFilamentModelLabels;
use BackedEnum;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Override;
use UnitEnum;

class ReviewResource extends Resource
{
    use TranslatableFilamentModelLabels;

    protected static ?string $model = Review::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeft;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|UnitEnum|null $navigationGroup = 'فروشگاه';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return ReviewForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReviewsTable::configure($table);
    }

    #[Override]
    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->schema([
            Section::make([
                TextEntry::make('name')
                    ->label('نام'),
                IconEntry::make('is_approved')
                    ->label('تایید شده است؟')
                    ->boolean(),
                IconEntry::make('is_buyer')
                    ->label('محصول را خریده است؟')
                    ->boolean(),
                TextEntry::make('rating')
                    ->label('امتیاز')
                    ->placeholder('-')
                    ->formatStateUsing(function (?int $state): HtmlString {
                        if (! $state) {
                            return new HtmlString('<span class="text-gray-400">---</span>');
                        }

                        $starSvg = '
                            <svg
                                width="20"
                                height="20"
                                class="w-5 h-5 text-amber-400 fill-amber-400 inline-block"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.5"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"
                                />
                            </svg>';

                        $stars = str_repeat($starSvg, $state);

                        return new HtmlString("<div class=\"flex items-center gap-0.5\">{$stars}</div>");
                    })
                    ->html(),
                TextEntry::make('comment')
                    ->label('نظر')
                    ->columnSpanFull(),
            ])->columns(3),
            Section::make([
                TextEntry::make('user.phone_number')
                    ->label('کاربر')
                    ->url(fn(Review $record) => UserResource::getUrl('view', ['record' => $record->user_id]))
                    ->color('info'),
                TextEntry::make('product.title')
                    ->label('محصول')
                    ->url(fn(Review $record) => ProductResource::getUrl('view', ['record' => $record->product_id]))
                    ->color('info'),
            ]),
        ]);  
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReviews::route('/'),
            // 'create' => CreateReview::route('/create'),
            'edit' => EditReview::route('/{record}/edit'),
        ];
    }
}
