<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\TextInput;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-collection';
    public static function getNavigationBadge(): ?string
    {
        $count = \Illuminate\Support\Facades\Cache::remember('admin_total_users_badge', 60, function () {
            return static::getEloquentQuery()->count();
        });
        return 'Total : ' . $count;
    }

    /**
     * Exclude seller staff accounts from the top-level Users list;
     * staff members are displayed inside their Company Profile.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where(function (Builder $query) {
            $query->whereHas('company')
                ->orWhereDoesntHave('sellerStaff');
        });
    }
    public static function getNavigationBadgeColor(): ?string
    {
        return 'success'; // Options: danger, gray, info, primary, success, warning
    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')->required(),
                TextInput::make('email')->required(),
                TextInput::make('password')->required()->password()->dehydrateStateUsing(fn ($state) => bcrypt($state)),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\BadgeColumn::make('id')
                    ->label('User ID')
                    ->formatStateUsing(fn ($state) => '#' . $state)
                    ->color('secondary')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\TextColumn::make('company.name')->label('Company')->searchable()->placeholder('-'),
                Tables\Columns\BadgeColumn::make('account_role')
                    ->label('Role')
                    ->getStateUsing(function ($record) {
                        if ($record->isAdmin()) {
                            return 'Admin';
                        }
                        if ($record->company()->exists()) {
                            return 'Seller Owner';
                        }
                        if ($record->isFieldAgent()) {
                            return 'Field Agent';
                        }
                        return 'User';
                    })
                    ->colors([
                        'danger' => 'Admin',
                        'success' => 'Seller Owner',
                        'info' => 'Field Agent',
                        'secondary' => 'User',
                    ]),
                Tables\Columns\TextColumn::make('created_at')->dateTime('d M Y, h:i A')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }
    
    public static function getRelations(): array
    {
        return [
            //
        ];
    }
    //   public static function canCreate(): bool
    // {
    //     return false; // Change this to your actual logic
    // }
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }    
}
