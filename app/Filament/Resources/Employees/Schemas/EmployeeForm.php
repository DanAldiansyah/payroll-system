<?php

namespace App\Filament\Resources\Employees\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Karyawan')
                    ->description('Data pokok karyawan dan ID mesin absensi fingerprint.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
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
                            ->placeholder('Contoh: Kandang Layer, Gudang Pakan, Distribusi Telur')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('fingerprint_id')
                            ->label('Fingerprint ID')
                            ->placeholder('Contoh: FP001')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                    ]),
                Section::make('Kompensasi Bulanan')
                    ->description('Gaji pokok digunakan sebagai dasar daily rate (Gaji Pokok / 28 hari).')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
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
                    ]),
            ]);
    }
}
