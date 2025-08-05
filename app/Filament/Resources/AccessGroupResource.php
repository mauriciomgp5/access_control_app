<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AccessGroupResource\Pages;
use App\Models\AccessGroup;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AccessGroupResource extends Resource
{
    protected static ?string $model = AccessGroup::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationLabel = 'Grupos de Acesso';

    protected static ?string $modelLabel = 'Grupo de Acesso';

    protected static ?string $pluralModelLabel = 'Grupos de Acesso';

    protected static ?string $navigationGroup = 'Gestão de Acesso';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informações do Grupo')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nome')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('code')
                            ->label('Código')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Forms\Components\Textarea::make('description')
                            ->label('Descrição')
                            ->maxLength(65535)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Configurações de Horário')
                    ->schema([
                        Forms\Components\TimePicker::make('start_time')
                            ->label('Horário de Início')
                            ->seconds(false),
                        Forms\Components\TimePicker::make('end_time')
                            ->label('Horário de Fim')
                            ->seconds(false),
                        Forms\Components\CheckboxList::make('days_of_week')
                            ->label('Dias da Semana')
                            ->options([
                                1 => 'Segunda-feira',
                                2 => 'Terça-feira',
                                3 => 'Quarta-feira',
                                4 => 'Quinta-feira',
                                5 => 'Sexta-feira',
                                6 => 'Sábado',
                                7 => 'Domingo',
                            ])
                            ->columns(7),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('Status')
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->label('Ativo')
                            ->required(),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nome')
                    ->searchable(),
                Tables\Columns\TextColumn::make('code')
                    ->label('Código')
                    ->searchable(),
                Tables\Columns\TextColumn::make('start_time')
                    ->label('Início')
                    ->time()
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_time')
                    ->label('Fim')
                    ->time()
                    ->sortable(),
                Tables\Columns\TextColumn::make('employees_count')
                    ->label('Funcionários')
                    ->counts('employees'),
                Tables\Columns\TextColumn::make('devices_count')
                    ->label('Dispositivos')
                    ->counts('devices'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Ativo'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAccessGroups::route('/'),
            'create' => Pages\CreateAccessGroup::route('/create'),
            'edit' => Pages\EditAccessGroup::route('/{record}/edit'),
        ];
    }
}
