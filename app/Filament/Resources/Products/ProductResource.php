<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products;

use App\Filament\Resources\AdminResource;
use App\Filament\Resources\Products\Pages\ManageProducts;
use App\Models\Product;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;

/** عرض بس للأدمن: المنتجات وروابطها الخارجية. التعديل بيتم من لوحة التاجر. */
class ProductResource extends AdminResource
{
    protected static ?string $model = Product::class;

    protected static ?string $modelLabel = 'منتج';

    protected static ?string $pluralModelLabel = 'المنتجات';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('المنتج')->searchable(),
                TextColumn::make('merchant.store_name')->label('التاجر')->searchable(),
                TextColumn::make('price')->label('السعر')->money('EGP'),
                TextColumn::make('unit')->label('الوحدة')->toggleable(),
                TextColumn::make('external_url')
                    ->label('رابط خارجي')
                    ->limit(40)
                    ->placeholder('—')
                    ->tooltip('لو فيه رابط، كود QR بيوصّل الزبون لموقع التاجر على طول.')
                    ->url(fn (Product $r) => $r->external_url, shouldOpenInNewTab: true),
                IconColumn::make('is_visible')->label('ظاهر')->boolean(),
                TextColumn::make('created_at')->label('اتضاف')->date()->sortable(),
            ])
            ->filters([
                Filter::make('has_external_url')->label('ليهم رابط خارجي بس')->query(fn ($query) => $query->whereNotNull('external_url'))->toggle(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with(['merchant']))
            ->recordActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageProducts::route('/')];
    }
}
