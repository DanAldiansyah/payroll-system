<?php

namespace App\Filament\Resources\Employees\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nip')
                    ->label('NIP')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('name')
                    ->label('Nama Karyawan')
                    ->required()
                    ->maxLength(255),
                TextInput::make('division')
                    ->label('Divisi')
                    ->required()
                    ->maxLength(255),
                TextInput::make('fingerprint_id')
                    ->label('Fingerprint ID')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('basic_salary')
                    ->label('Gaji Pokok')
                    ->numeric()
                    ->prefix('Rp')
                    ->minValue(0)
                    ->required(),
                TextInput::make('fixed_allowance')
                    ->label('Tunjangan Tetap')
                    ->numeric()
                    ->prefix('Rp')
                    ->minValue(0)
                    ->default(0)
                    ->required(),
            ]);
    }
}
