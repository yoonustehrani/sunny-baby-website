<?php

namespace App\Filament\Resources\Brands\Schemas;

use App\Filament\Forms\Components\MediaLibrary;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Forms\Components\PhotoPicker;
use App\Models\Media;
use App\Services\MediaUploader;
use Filament\Actions\Action;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class BrandForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->translateLabel()
                    ->required(),
                TextInput::make('slug')
                    ->translateLabel()
                    ->required(),
                PhotoPicker::make('featured_image_id')
                    ->label('Featured Product Image'),
                // Calling your custom Multi Photo Picker
                // PhotoPicker::make('gallery_image_ids')
                //     ->label('Product Gallery Images')
                //     ->multiple(),
                // Section::make('مدیا')->schema([
                //     Hidden::make('media_id')
                //         ->translateLabel()
                //         ->required(),
                //     TextEntry::make('media_display')
                //         ->label('لوگو برند')
                //         ->state(function (Get $get) {
                //             $mediaId = $get('media_id');
                            
                //             if (!$mediaId) {
                //                 return '
                //                     <div class="text-center p-6 border-2 border-dashed border-gray-300 rounded-lg">
                //                         <div class="text-gray-400">هیچ تصویری انتخاب نشده است</div>
                //                         <div class="text-sm text-gray-400 mt-1">از دکمه زیر برای انتخاب تصویر استفاده کنید</div>
                //                     </div>
                //                 ';
                //             }
                            
                //             $media = Media::find($mediaId);
                //             if (!$media) {
                //                 return '
                //                     <div class="text-center p-4 bg-red-50 border border-red-200 rounded-lg">
                //                         <div class="text-red-600">رسانه یافت نشد (ID: ' . $mediaId . ')</div>
                //                     </div>
                //                 ';
                //             }
                            
                //             return '
                //                 <div class="flex items-start gap-4 p-4 border rounded-lg bg-white dark:bg-gray-800 shadow-sm">
                //                     <div class="flex-shrink-0">
                //                         <img 
                //                             src="' . $media->url . '" 
                //                             alt="' . e($media->original_name ?? 'Media') . '" 
                //                             style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px;"
                //                             class="shadow-md"
                //                         />
                //                     </div>
                //                     <div class="flex-1">
                //                         <div class="flex items-center justify-between">
                //                             <div class="font-medium text-gray-900 dark:text-gray-100">
                //                                 ' . e($media->original_name ?? 'بدون عنوان') . '
                //                             </div>
                //                             <div class="text-xs text-gray-400 bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded">
                //                                 ID: ' . $mediaId . '
                //                             </div>
                //                         </div>
                //                         ' . ($media->description ? '<div class="text-sm text-gray-500 dark:text-gray-400 mt-1">' . e($media->description) . '</div>' : '') . '
                //                         <div class="text-xs text-gray-400 mt-2">
                //                             ' . ($media->file_name ?? '') . '
                //                         </div>
                //                     </div>
                //                 </div>
                //             ';
                //         })
                //         ->html(true),
                    // Action::make('addMedia')
                    //     ->label('انتخاب لوگو برند')
                    //     ->translateLabel()
                    //     ->modalHeading('گالری')
                    //     ->modalDescription('یک تصویر انتخاب کنید.') 
                    //     ->modalWidth(Width::SevenExtraLarge)
                    //     ->color('info')
                    //     // ->modalButton('Save')
                    //     ->schema([
                    //         Action::make('uploadMedia')
                    //             ->label('آپلود فایل جدید')
                    //             ->schema([
                    //                 FileUpload::make('files')
                    //                     ->saveUploadedFileUsing(function ($file) {
                    //                         return (new MediaUploader())->upload($file);
                    //                     })
                    //             ])->action(function(array $data, $livewire) {
                    //                 Notification::make()
                    //                 ->title('با موفقیت آپلود شد.')
                    //                 ->success()
                    //                 ->send();
                    //             }),
                    //         MediaPicker::make('media_id')
                    //             ->hiddenLabel()
                    //             ->live()
                    //     ])
                    //     ->action(function (array $data, Set $set) {
                    //         $set('media_id', $data['media_id']);
                    //     }),
                // ]), 
            ]);
    }
}
