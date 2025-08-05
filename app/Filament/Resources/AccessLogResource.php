<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AccessLogResource\Pages;
use App\Models\AccessLog;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AccessLogResource extends Resource
{
    protected static ?string $model = AccessLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Logs de Acesso';

    protected static ?string $modelLabel = 'Log de Acesso';

    protected static ?string $pluralModelLabel = 'Logs de Acesso';

    protected static ?string $navigationGroup = 'Gestão de Acesso';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informações do Acesso')
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label('Funcionário')
                            ->relationship('employee', 'name')
                            ->searchable()
                            ->preload(),
                        Forms\Components\Select::make('device_id')
                            ->label('Dispositivo')
                            ->relationship('device', 'name')
                            ->required(),
                        Forms\Components\Select::make('access_type')
                            ->label('Tipo de Acesso')
                            ->options([
                                'entrance' => 'Entrada',
                                'exit' => 'Saída',
                                'denied' => 'Negado',
                            ])
                            ->required(),
                        Forms\Components\Select::make('auth_method')
                            ->label('Método de Autenticação')
                            ->options([
                                'card' => 'Cartão',
                                'fingerprint' => 'Digital',
                                'face' => 'Facial',
                                'password' => 'Senha',
                                'manual' => 'Manual',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('auth_identifier')
                            ->label('Identificador de Autenticação')
                            ->maxLength(255),
                        Forms\Components\DateTimePicker::make('access_time')
                            ->label('Data/Hora do Acesso')
                            ->required(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Informações Adicionais')
                    ->schema([
                        Forms\Components\TextInput::make('device_log_id')
                            ->label('ID do Log no Dispositivo')
                            ->maxLength(255),
                        Forms\Components\Textarea::make('notes')
                            ->label('Observações')
                            ->maxLength(65535)
                            ->columnSpanFull(),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee.name')
                    ->label('Funcionário')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('device.name')
                    ->label('Dispositivo')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('access_type')
                    ->label('Tipo')
                    ->colors([
                        'success' => 'entrance',
                        'warning' => 'exit',
                        'danger' => 'denied',
                    ]),
                Tables\Columns\BadgeColumn::make('auth_method')
                    ->label('Método')
                    ->colors([
                        'primary' => 'card',
                        'info' => 'fingerprint',
                        'success' => 'face',
                        'warning' => 'password',
                        'secondary' => 'manual',
                    ]),
                Tables\Columns\TextColumn::make('auth_identifier')
                    ->label('Identificador')
                    ->searchable(),
                Tables\Columns\TextColumn::make('access_time')
                    ->label('Data/Hora')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('notes')
                    ->label('Observações')
                    ->limit(50)
                    ->searchable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('employee')
                    ->label('Funcionário')
                    ->relationship('employee', 'name'),
                Tables\Filters\SelectFilter::make('device')
                    ->label('Dispositivo')
                    ->relationship('device', 'name'),
                Tables\Filters\SelectFilter::make('access_type')
                    ->label('Tipo de Acesso')
                    ->options([
                        'entrance' => 'Entrada',
                        'exit' => 'Saída',
                        'denied' => 'Negado',
                    ]),
                Tables\Filters\SelectFilter::make('auth_method')
                    ->label('Método de Autenticação')
                    ->options([
                        'card' => 'Cartão',
                        'fingerprint' => 'Digital',
                        'face' => 'Facial',
                        'password' => 'Senha',
                        'manual' => 'Manual',
                    ]),
                Tables\Filters\Filter::make('access_time')
                    ->label('Período')
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label('De'),
                        Forms\Components\DatePicker::make('until')
                            ->label('Até'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when(
                                $data['from'],
                                fn ($query) => $query->whereDate('access_time', '>=', $data['from'])
                            )
                            ->when(
                                $data['until'],
                                fn ($query) => $query->whereDate('access_time', '<=', $data['until'])
                            );
                    })
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('access_time', 'desc');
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
            'index' => Pages\ListAccessLogs::route('/'),
            'create' => Pages\CreateAccessLog::route('/create'),
            'view' => Pages\ViewAccessLog::route('/{record}'),
            'edit' => Pages\EditAccessLog::route('/{record}/edit'),
        ];
    }
}
