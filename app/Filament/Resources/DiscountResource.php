<?php

namespace App\Filament\Resources;

use App\Models\Discount;
use Filament\Resources\Form;
use Filament\Resources\Table;
use Filament\Resources\Resource;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\BooleanColumn;
use App\Filament\Resources\DiscountResource\Pages\ListDiscounts;
use App\Filament\Resources\DiscountResource\Pages\CreateDiscount;
use App\Filament\Resources\DiscountResource\Pages\EditDiscount;

class DiscountResource extends Resource
{
    protected static ?string $model = Discount::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('code')
                    ->label('Coupon Code')
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('value')
                    ->label('Discount Value')
                    ->numeric()
                    ->required(),
                Select::make('type')
                    ->options([
                        'percentage' => 'Percentage',
                        'fixed' => 'Fixed Amount',
                    ])
                    ->default('percentage')
                    ->required(),
                DatePicker::make('valid_from')
                    ->label('Valid From'),
                DatePicker::make('valid_until')
                    ->label('Valid Until'),
                TextInput::make('usage_limit')
                    ->label('Usage Limit')
                    ->numeric(),
                Toggle::make('is_active')
                    ->label('Is Active')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Coupon Code'),
                TextColumn::make('value')
                    ->label('Value'),
                TextColumn::make('type')
                    ->label('Type'),
                BooleanColumn::make('is_active')
                    ->label('Active'),
                TextColumn::make('times_used')
                    ->label('Times Used'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDiscounts::route('/'),
            'create' => CreateDiscount::route('/create'),
            'edit' => EditDiscount::route('/{record}/edit'),
        ];
    }
}
