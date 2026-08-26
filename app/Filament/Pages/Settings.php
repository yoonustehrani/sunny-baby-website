<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Illuminate\Support\Arr;
use UnitEnum;

class Settings extends Page implements HasForms
{
    use InteractsWithForms, HasPageShield;

    public ?array $data = [];

    protected string $view = 'filament.pages.settings';

    protected static string|UnitEnum|null $navigationGroup = 'سیستم';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog;

    protected static ?string $navigationLabel = 'تنظیمات';

    protected static ?string $title = 'تنظیمات وبسایت';

    protected static ?int $navigationSort = 2;

    public function mount(): void
    {
        $settings = Setting::all()
            ->mapWithKeys(fn (Setting $setting) => [
                $setting->name => $setting->value,
            ])
            ->toArray();

        $this->form->fill($settings);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Settings')
                    ->persistTabInQueryString()
                    ->tabs([
                        self::generalTab(),
                        self::shippingTab(),
                        // Tab::make('فروشگاه')
                        //     ->icon(Heroicon::ShoppingCart)
                        //     ->schema([
                        //         // fields...
                        //     ]),

                        // Tab::make('پرداخت')
                        //     ->icon(Heroicon::CurrencyDollar)
                        //     ->schema([
                        //         // fields...
                        //     ]),

                        // Tab::make('اعلان‌ها')
                        //     ->icon(Heroicon::BellAlert)
                        //     ->schema([
                        //         // fields...
                        //     ]),
                    ])->contained(false),
                    //->vertical()
            ]);
    }

    public function save()
    {
        $formData = $this->form->getState();

        foreach ($formData as $name => $value) {
            $setting = Setting::whereName($name)->first() ?: new Setting(['name' => $name]);
            $setting->value = $value;
            $setting->save();
        }
        
        Notification::make()
            ->title('تنظیمات ذخیره شد')
            ->success()
            ->send();
        // $this->notify('success', 'تنظیمات ذخیره شد.');
    }

    protected static function saveButton()
    {
        return Flex::make([])
            ->columnSpanFull()
            ->alignCenter()
            ->schema([
                Actions::make([
                    Action::make('save')
                        ->label('ذخیره')
                        ->action('save')
                ])
            ]);
    }

    protected static function generalTab(): Tab
    {
        return Tab::make('عمومی')
            ->key('general')
            ->icon(Heroicon::Cog6Tooth)
            ->schema([
                Section::make('هدر')
                    ->columns(3)
                    ->schema([
                        FileUpload::make('header.logo')
                            ->label('لوگو')
                            ->image()
                            ->maxSize(200)
                            ->required()
                            ->preserveFilenames(),
                        TextInput::make('header.logo_alt')
                            ->label('متن جایگزین لوگو'),
                    ]),
                Section::make('فوتر')
                    ->columns(3)
                    ->schema([
                        TextInput::make('footer.phone')
                            ->prefixIcon(Heroicon::Phone)
                            ->extraAttributes([
                                'dir' => 'ltr'
                            ])
                            ->label('شماره تلفن'),
                        TextInput::make('footer.map_url')
                            ->prefixIcon(Heroicon::MapPin)
                            ->extraAttributes([
                                'dir' => 'ltr'
                            ])
                            ->label('لینک آدرس روی مپ'),
                        Textarea::make('footer.address')
                            ->rows(3)
                            ->label('آدرس'),
                        // CodeEditor::make('footer.enamad')
                        //     ->extraAttributes([
                        //         'dir' => 'ltr'
                        //     ])
                        //     ->language(Language::Html)
                        //     ->label('کد نماد'),
                        // Repeater::make('footer.social')
                        //     ->schema([
                        //         TextInput::make('title')
                        //             ->label('عنوان'),
                        //         FileUpload::make('icon')
                        //             ->label('آیکن'),
                        //         TextInput::make('url')
                        //             ->label('لینک')
                        //             ->extraAttributes([
                        //                 'dir' => 'ltr'
                        //             ])
                        //             ->url(),
                        //     ])
                        //     ->label('شبکه های اجتماعی'),
                        self::saveButton()
                    ])
            ]);
    }

    protected static function shippingTab(): Tab
    {
        return Tab::make('حمل و نقل')
            ->key('shipping')
            ->icon(Heroicon::Truck)
            ->schema([
                Section::make('پست پیشتاز')
                    ->schema([
                        Repeater::make('pishtaz[weight_prices]')
                            ->label('نرخ وزن ها')
                            ->columns(3)
                            ->schema([
                                TextInput::make('weight')
                                    ->label('وزن')
                                    ->integer()
                                    ->minValue(0)
                                    ->required()
                                    ->extraAttributes(['dir' => 'ltr'])
                                    ->prefix('گرم'),
                                TextInput::make('price')
                                    ->translateLabel()
                                    ->numeric()
                                    ->mask(RawJs::make('$money($input)'))
                                    ->stripCharacters(',')
                                    ->prefix('تومان')
                                    ->extraAttributes(['dir' => 'ltr'])
                                    ->required()
                            ])->reorderable(false),
                        self::saveButton()
                    ])
            ]);
    }
}
