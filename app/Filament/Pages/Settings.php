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
use Filament\Forms\Components\KeyValue;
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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use UnitEnum;
use ZipArchive;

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
            ->mapWithKeys(fn(Setting $setting) => [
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
                        self::mainPage(),
                        self::shippingTab(),
                        Tab::make('پرداخت')
                            ->key('payment')
                            ->icon(Heroicon::CurrencyDollar)
                            ->schema([
                                Section::make('کارت به کارت')
                                    ->schema([
                                        Toggle::make('card_payment_gateway.enabled')
                                            ->label('فعال'),
                                        Repeater::make('card_payment_gateway.cards')
                                            ->label('کارت های بانکی')
                                            ->columns(2)
                                            ->schema([
                                                TextInput::make('card_number')
                                                    ->label('شماره کارت')
                                                    ->extraAttributes(['dir' => 'ltr'])
                                                    ->required(),
                                                TextInput::make('card_name')
                                                    ->label('نام صاحب کارت')
                                                    ->required(),
                                            ]),
                                        static::saveButton(),
                                    ]),
                                Section::make('زرین پال')
                                    ->schema([
                                        Toggle::make('zarinpal_payment_gateway.enabled')
                                            ->label('فعال'),
                                        // Toggle::make('zarinpal_payment_gateway.sandbox')
                                        //     ->label('درگاه تستی')
                                        //     ->default(true),
                                        static::saveButton(),
                                    ])
                            ]),
                        self::smsTab(),
                        self::invoiceTab(),
                        self::importExportTab(),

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

    protected static function mainPage(): Tab
    {
        return Tab::make('صفحه اصلی')
            ->key('mainpage')
            ->icon(Heroicon::OutlinedDocumentCheck)
            ->schema([
                Section::make('زیر اسلایدر')
                    ->schema([
                        Repeater::make('mainpage.category_banners')
                            ->label('بنرهای دسته بندی')
                            ->columns(2)
                            ->schema([
                                Select::make('category_id')
                                    ->options(fn() => get_categories_tree())
                                    ->searchable()
                                    ->label('دسته بندی'),
                                FileUpload::make('banner')
                                    ->label('بنر')
                                    ->image()
                                    ->maxSize(200)
                                    ->preserveFilenames()
                                    ->directory('settings'),
                            ])
                            ->saved(function() {
                                Cache::forget('category-banners');
                            }),
                    ]),
                self::saveButton()
            ]);
    }

    protected static function generalTab(): Tab
    {
        return Tab::make('عمومی')
            ->key('general')
            ->icon(Heroicon::Cog6Tooth)
            ->schema([
                Section::make([
                    TextInput::make('general.title')
                        ->label('عنوان سایت'),
                ]),
                Section::make('هدر')
                    ->icon(Heroicon::DocumentArrowUp)
                    ->columns(3)
                    ->schema([
                        FileUpload::make('header.logo')
                            ->label('لوگو')
                            ->image()
                            ->maxSize(200)
                            ->preserveFilenames()
                            ->directory('settings'),
                        FileUpload::make('header.logo_mobile')
                            ->label('لوگو موبایل')
                            ->image()
                            ->maxSize(200)
                            ->preserveFilenames()
                            ->directory('settings'),
                        TextInput::make('header.logo_alt')
                            ->label('متن جایگزین لوگو'),
                    ]),
                Section::make('فوتر')
                    ->columns(3)
                    ->icon(Heroicon::DocumentArrowDown)
                    ->schema([
                        FileUpload::make('footer.logo')
                            ->label('لوگو')
                            ->image()
                            ->maxSize(200)
                            ->directory('settings')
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
                            ]),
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

    protected static function invoiceTab(): Tab
    {
        return Tab::make('فاکتور')
            ->key('invoice')
            ->icon(Heroicon::DocumentCurrencyDollar)
            ->schema([
                Section::make('')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('invoice.logo')
                            ->label('لوگو')
                            ->image()
                            ->maxSize(200)
                            ->preserveFilenames()
                            ->directory('settings'),
                        Textarea::make('invoice.footnote')
                            ->label('پاورقی')
                            ->autosize()
                            ->hint('این بخش زیر هر برچسب/فاکتور ذکر می شود.'),
                        KeyValue::make('invoice.address')
                            ->label('آدرس فرستنده/فروشنده')
                            ->reorderable()
                            ->hint('اجزای آدرس را به شکل عنوان و محتوا وارد کنید')
                            ->columnSpanFull(),
                        self::saveButton()
                    ])
            ]);
    }

    protected static function importExportTab(): Tab
    {
        return Tab::make('درون و برونریزی')
            ->key('import-export')
            ->icon(Heroicon::ArrowsUpDown)
            ->schema([
                Section::make([
                    TextEntry::make('export-description')
                        ->label('توجه')
                        ->state('با کلیک روی دکمه زیر می توانید فایل خروجی تنظیمات را دریافت کنید.'),
                    Action::make('export-settings')
                        ->label('برون ریزی تنظیمات')
                        ->icon(Heroicon::ArrowUp)
                        ->color('gray')
                        ->action(function () {
                            $jsonContent = Setting::all()->toJson(JSON_PRETTY_PRINT);
                            $zipFileName = 'settings-export-' . now()->format('Y-m-d-His') . '.zip';
                            $tempDir = storage_path('app/temp-exports');
                            if (!File::exists($tempDir)) {
                                File::makeDirectory($tempDir, 0755, true);
                            }
                            $zipPath = $tempDir . '/' . $zipFileName;
                            $zip = new ZipArchive();
                            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                                $zip->addFromString('settings.json', $jsonContent);
                                $zip->addFromString('README.txt', 'Exported on: ' . now()->toDateTimeString());
                                $directoryToZip = storage_path('app/public/settings');
                                if (File::exists($directoryToZip)) {
                                    $files = File::allFiles($directoryToZip);
                                    foreach ($files as $file) {
                                        $filePathOnServer = $file->getRealPath();
                                        $relativePathInZip = 'settings/' . $file->getRelativePathname();

                                        $zip->addFile($filePathOnServer, $relativePathInZip);
                                    }
                                }
                                $zip->close();
                            }
                            return response()->download($zipPath, $zipFileName, [
                                'Content-Type' => 'application/zip',
                            ])->deleteFileAfterSend(true);
                        })
                ])->columnSpan(1),
                Section::make([
                    TextEntry::make('import-description')
                        ->label('توجه')
                        ->state('با کلیک روی دکمه زیر می توانید فایلی که قبلا برون ریزی کرده بودید را وارد کنید.'),
                    Action::make('import-settings')
                        ->label('درون ریزی تنظیمات')
                        ->icon(Heroicon::ArrowDown)
                        ->color('gray')
                        ->modal()
                        ->modalHeading('درون ریزی تنظیمات از فایل')
                        ->schema([
                            FileUpload::make('imported_file')
                                ->label('فایل تنظیمات')
                                ->disk('local') // Use a non-public disk for security
                                ->directory('temp-imports')
                                ->rules(['required', 'file', 'mimes:zip'])
                                ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed']),
                        ])
                        ->action(function (array $data) {
                            // 1. Get the uploaded zip path from the form payload
                            $relativeZipPath = $data['imported_file'];
                            $disk = Storage::disk('local');
                            $fullZipPath = $disk->path($relativeZipPath);

                            // 2. Prepare a temporary extraction directory
                            $extractPath = storage_path('app/temp-imports/extracted_' . time());

                            $zip = new ZipArchive();

                            if ($zip->open($fullZipPath) !== true) {
                                Notification::make()
                                    ->title('خطا در باز کردن فایل زیپ')
                                    ->danger()
                                    ->send();
                                return;
                            }

                            // 3. Extract the ZIP contents
                            $zip->extractTo($extractPath);
                            $zip->close();

                            // 4. Run your custom database procedure (Example: reading settings.json)
                            $jsonFilePath = $extractPath . '/settings.json';

                            if (file_exists($jsonFilePath)) {
                                $settingsData = collect(json_decode(file_get_contents($jsonFilePath), true))
                                    ->mapWithKeys(fn($item) => [$item['name'] => $item['value']]);

                                DB::transaction(function () use ($settingsData) {
                                    foreach ($settingsData as $key => $value) {
                                        Setting::updateOrCreate(['name' => $key], ['value' => $value]);
                                    }
                                });

                                Notification::make()
                                    ->title('تنظیمات با موفقیت درون ریزی شدند. صفحه را رفرش کنید.')
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('فایل تنظیمات معتبر در زیپ یافت نشد')
                                    ->warning()
                                    ->send();
                            }

                            if (!File::exists(storage_path('app/public/settings'))) {
                                File::makeDirectory(storage_path('app/public/settings'), 0755, true);
                            }

                            File::copyDirectory($extractPath . '/settings', storage_path('app/public/settings'));

                            // 5. Cleanup temporary extracted files and the original uploaded ZIP
                            File::deleteDirectory($extractPath);
                            $disk->delete($relativeZipPath);
                        })

                ])->columnSpan(1)
            ])->columns(2);
    }
}
