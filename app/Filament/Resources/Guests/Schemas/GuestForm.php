<?php

namespace App\Filament\Resources\Guests\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GuestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Tamu')
                    ->description('Identitas undangan dan status konfirmasi kehadiran.')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')->label('Nama Tamu')->columnSpanFull()
                            ->disabled(fn () => auth()->user()->isStaff())
                            ->required(),
                        Toggle::make('is_private_cat')->label('Tamu Lantai 2 (private)')->columnSpanFull()
                            ->disabled(fn () => auth()->user()->isStaff()),
                        Toggle::make('is_attending')->label('Akan Hadir')->columnSpanFull()
                            ->disabled(fn () => auth()->user()->isStaff()),
                        Toggle::make('has_answer')->label('Sudah RSVP')->columnSpanFull(),
                        TextInput::make('amount_of_guest')->label('Jumlah Tamu (Pax)')->columnSpanFull()
                            ->numeric()
                            ->disabled(fn () => auth()->user()->isStaff())
                            ->default(1),
                        Textarea::make('wishes')->label('Ucapan & Doa')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
