<?php

namespace App\Filament\Pages;

use App\Enums\UserRoleType;
use App\Models\Setting;
use App\Models\User;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
use Filament\Schemas\Components\Utilities\Set;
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
                        self::smsTab(),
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
                            ->preserveFilenames(),
                        TextInput::make('header.logo_alt')
                            ->label('متن جایگزین لوگو'),
                    ]),
                Section::make('فوتر')
                    ->columns(3)
                    ->schema([
                        FileUpload::make('footer.logo')
                            ->label('لوگو')
                            ->image()
                            ->maxSize(200)
                            ->preserveFilenames(),
                        TextInput::make('footer.logo_alt')
                            ->label('متن جایگزین لوگو'),
                        TextInput::make('footer.phone')
                            ->prefixIcon(Heroicon::Phone)
                            ->extraAttributes([
                                'dir' => 'ltr'
                            ])
                            ->label('شماره تلفن'),
                        Textarea::make('footer.phone_description')
                            ->label('ساعات کاری'),
                        TextInput::make('footer.map_url')
                            ->prefixIcon(Heroicon::MapPin)
                            ->extraAttributes([
                                'dir' => 'ltr'
                            ])
                            ->label('لینک آدرس روی مپ'),
                        Textarea::make('footer.address')
                            ->label('آدرس'),
                        TextInput::make('footer.enamad_url')
                            ->extraAttributes([
                                'dir' => 'ltr'
                            ])
                            ->url()
                            ->label('لینک مخصوص نماد'),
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
                Section::make([
                    RichEditor::make('product_page[shipping_description]')
                        ->label('شرایط ارسال (صفحه محصول)')
                ])->columns(2),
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

    protected static function smsTab(): Tab
    {
        return Tab::make('پیامک')
            ->key('sms')
            ->icon(Heroicon::ChatBubbleLeft)
            ->schema([
                Section::make([
                    Toggle::make('sms.enabled')
                        ->label('پیامک ها ارسال شوند')
                        ->afterStateUpdated(function (Set $set, bool $state) {
                            if ($state == false) {
                                $set('sms.out_of_stock', false);
                                $set('sms.low_on_stock', false);
                            }
                        })
                        ->reactive(),
                    Toggle::make('sms.out_of_stock')
                        ->label('پیامک کمبود موجودی محصول'),
                    Toggle::make('sms.low_on_stock')
                        ->label('پیامک اتمام موجودی محصول'),
                    Select::make('sms.managers')
                        ->multiple()
                        ->label('مدیران انبار')
                        ->searchable()
                        ->options(
                            User::query()
                                ->where('role_type', UserRoleType::ADMIN)
                                ->pluck('name', 'id')
                        ),
                    // Repeater::make('sms.managers')
                    //     ->label('مدیران انبار')
                    //     ->belowLabel('پیامک های اخطار موجودی به این افراد ارسال شود.')
                    //     ->schema([
                    //         TextInput::make('phone_number')
                    //             ->translateLabel()
                    //             ->extraAttributes([
                    //                 'dir' => 'ltr'
                    //             ])
                    //     ])
                    //     ->columnSpan(1),
                    self::saveButton()
                ])->columns(3),
            ]);
    }
}
