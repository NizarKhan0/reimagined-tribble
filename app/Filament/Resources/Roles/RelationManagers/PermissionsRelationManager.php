<?php

namespace App\Filament\Resources\Roles\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PermissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'permissions';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('guard_name')
                    ->default('web')
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('guard_name')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
                // AttachAction::make(),
                // AttachAction::make()
                //         ->preloadRecordSelect()
                //         ->multiple(),
                AttachAction::make()
                    ->preloadRecordSelect()
                    ->multiple()
                    ->after(function ($action, $record, $data) {
                        // Auto sync relationship
                        // $this->getOwnerRecord() ialah helper method yang disediakan oleh Filament untuk ambil model “parent” (dalam kes ni — Role).
                        $role = $this->getOwnerRecord();
                        // dd($role);
                        //givePermissionTo() method ni datang dari Spatie Permission package untuk bagi permission kat role
                        $role->givePermissionTo($record);

                        // Flush cache
                        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                DetachAction::make()
                    ->after(function ($action, $record) {
                        // Auto sync relationship
                        // $this->getOwnerRecord() ialah helper method yang disediakan oleh Filament untuk ambil model “parent” (dalam kes ni — Role).
                        $role = $this->getOwnerRecord();
                        // dd($role);
                        //revokePermissionTo() method ni datang dari Spatie Permission package untuk revoke permission kat role
                        $role->revokePermissionTo($record);

                         // Flush cache
                        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
                        $action->success();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
