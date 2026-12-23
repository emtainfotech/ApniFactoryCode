<?php

namespace App\Filament\Resources\CompanyResource\RelationManagers;

use App\Models\SellerRole;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Resources\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;

class StaffRelationManager extends RelationManager
{
    protected static string $relationship = 'staff';

    protected static ?string $recordTitleAttribute = 'id';

    protected static ?string $title = 'Company Staff Members';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Placeholder::make('staff_user_id')
                    ->label('Staff User ID')
                    ->content(fn ($record) => $record ? ('#' . $record->user_id) : '-'),
                Forms\Components\Placeholder::make('staff_name')
                    ->label('Staff Name')
                    ->content(fn ($record) => $record?->user?->name ?? '-'),
                Forms\Components\Placeholder::make('staff_email')
                    ->label('Email Address')
                    ->content(fn ($record) => $record?->user?->email ?? '-'),
                Forms\Components\Select::make('seller_role_id')
                    ->label('Staff Role')
                    ->options(fn () => SellerRole::orderBy('id')->pluck('label', 'id')->toArray())
                    ->required(),
                Forms\Components\Toggle::make('is_active')
                    ->label('Active Staff Access'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\BadgeColumn::make('user_id')
                    ->label('User ID')
                    ->formatStateUsing(fn ($state) => '#' . $state)
                    ->color('primary')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Staff Name')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable(),
                Tables\Columns\BadgeColumn::make('role.label')
                    ->label('Role')
                    ->formatStateUsing(fn ($state, $record) => $state ?: ($record->role?->name ?? 'Staff'))
                    ->color('info'),
                Tables\Columns\TextColumn::make('invitedBy.name')
                    ->label('Invited By')
                    ->default('Owner'),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Active')
                    ->onColor('success')
                    ->offColor('danger')
                    ->updateStateUsing(function ($record, $state) {
                        $active = (bool) $state;
                        $record->is_active = $active;
                        if ($active) {
                            $record->activated_at = now();
                            $record->deactivated_at = null;
                        } else {
                            $record->deactivated_at = now();
                        }
                        $record->save();
                        return $active;
                    }),
                Tables\Columns\TextColumn::make('activated_at')
                    ->label('Activated At')
                    ->dateTime('d M Y, h:i A')
                    ->placeholder('-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Added On')
                    ->dateTime('d M Y')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active Status'),
            ])
            ->headerActions([
                //
            ])
            ->actions([
                Tables\Actions\Action::make('update_role')
                    ->label('Role')
                    ->icon('heroicon-o-key')
                    ->color('primary')
                    ->form([
                        Forms\Components\Select::make('seller_role_id')
                            ->label('Assign Role')
                            ->options(fn () => SellerRole::orderBy('id')->pluck('label', 'id')->toArray())
                            ->default(fn ($record) => $record->seller_role_id)
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        $record->seller_role_id = (int) $data['seller_role_id'];
                        $record->save();
                        \Filament\Notifications\Notification::make()
                            ->title('Staff role updated')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }
}
