<?php

namespace App\Filament\Resources\Features\RelationManagers;

use App\Enums\OptionContentType;
use App\Models\FeatureVariable;
use App\Traits\TranslatableFilamentModelLabels;
use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Override;

class VariablesRelationManager extends RelationManager
{
    use TranslatableFilamentModelLabels;

    protected static string $relationship = 'variables';

    public static function getModel(): string
    {
        return FeatureVariable::class;
    }

    #[Override]
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return 'متغیرها';
    }

    public function form(Schema $schema): Schema
    {
        $contentInput = match ($this->getOwnerRecord()->option_content_type) {
            OptionContentType::COLOR => ColorPicker::make('content')->label('رنگ'),
            OptionContentType::IMAGE => FileUpload::make('content')->label('تصویر'),
            default => TextInput::make('content')->label('محتوا'),
        };

        return $schema
            ->components([
                TextInput::make('label')
                    ->label('عنوان')
                    ->required(),
                $contentInput->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        $contentType = $this->getOwnerRecord()->option_content_type;
        return $table
            ->recordTitleAttribute('label')
            ->columns([
                TextColumn::make('content')
                    ->label('محتوا')
                    ->html(true)
                    ->getStateUsing(function (Model $record) use ($contentType) {
                        return match ($contentType) {
                            OptionContentType::COLOR => "<div class='circle-color'><div style='background-color: {$record->content};'></div><span>{$record->content}</span></div>",
                            OptionContentType::IMAGE => "<div class='circle-color'><div><img src='" . asset('storage/' . $record->content) . "'></div><span>{$record->content}</span></div>",
                            default => $record->content,
                        };
                    }),
                TextColumn::make('label')
                    ->label('عنوان')
                    ->searchable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
                // AssociateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                // DissociateAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // DissociateBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
