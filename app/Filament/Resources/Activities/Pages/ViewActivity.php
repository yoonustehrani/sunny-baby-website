<?php

namespace App\Filament\Resources\Activities\Pages;

use App\Filament\Resources\Activities\ActivityResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Infolists;
use Filament\Schemas\Schema;
use Override;

class ViewActivity extends ViewRecord
{
    #[Override]
    public static function getResource(): string
    {
        return ActivityResource::class;
    }

    #[Override]
    public function infolist(Schema $schema): Schema
    {
        // return $schema
        //     ->components([
        //         Infolists\Components\TextEntry::make('name'),
        //         Infolists\Components\TextEntry::make('email'),
        //         Infolists\Components\TextEntry::make('notes')
        //             ->columnSpanFull(),
        //     ]);
        // dd('s');
        return parent::infolist($schema);
    }
}
