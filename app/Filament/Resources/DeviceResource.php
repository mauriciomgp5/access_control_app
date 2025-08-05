<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DeviceResource\Pages;
use App\Models\Device;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DeviceResource extends Resource
{
    protected static ?string $model = Device::class;

    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';

    protected static ?string $navigationLabel = 'Dispositivos';

    protected static ?string $modelLabel = 'Dispositivo';

    protected static ?string $pluralModelLabel = 'Dispositivos';

    protected static ?string $navigationGroup = 'Gestão de Acesso';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informações do Dispositivo')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nome')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('serial_number')
                            ->label('Número de Série')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Ex: CID001, SN123456, etc.')
                            ->placeholder('Digite o número de série do dispositivo'),
                        Forms\Components\TextInput::make('location')
                            ->label('Localização')
                            ->maxLength(255),
                        Forms\Components\Select::make('type')
                            ->label('Tipo')
                            ->options([
                                'entrance' => 'Entrada',
                                'exit' => 'Saída',
                                'both' => 'Entrada e Saída',
                            ])
                            ->required(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Configurações de Rede')
                    ->schema([
                        Forms\Components\TextInput::make('ip_address')
                            ->label('Endereço IP')
                            ->required()
                            ->ipv4(),
                        Forms\Components\TextInput::make('port')
                            ->label('Porta')
                            ->numeric()
                            ->default(80)
                            ->required(),
                        Forms\Components\TextInput::make('username')
                            ->label('Usuário')
                            ->maxLength(255)
                            ->helperText('Usuário de acesso ao dispositivo Control iD')
                            ->placeholder('Ex: admin'),
                        Forms\Components\TextInput::make('password')
                            ->label('Senha')
                            ->password()
                            ->maxLength(255)
                            ->helperText('Senha de acesso ao dispositivo Control iD')
                            ->placeholder('Digite a senha do dispositivo')
                            ->dehydrated(fn ($state) => filled($state))
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? $state : null),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Capacidades')
                    ->schema([
                        Forms\Components\CheckboxList::make('capabilities')
                            ->label('Capacidades')
                            ->options([
                                'card' => 'Cartão RFID',
                                'fingerprint' => 'Digital',
                                'face' => 'Reconhecimento Facial',
                                'password' => 'Senha',
                            ])
                            ->columns(4),
                    ]),

                Forms\Components\Section::make('Status')
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'online' => 'Online',
                                'offline' => 'Offline',
                                'maintenance' => 'Manutenção',
                            ])
                            ->default('offline')
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Ativo')
                            ->required(),
                    ])
                    ->columns(2)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nome')
                    ->searchable(),
                Tables\Columns\TextColumn::make('serial_number')
                    ->label('Número de Série')
                    ->searchable(),
                Tables\Columns\TextColumn::make('location')
                    ->label('Localização')
                    ->searchable(),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP')
                    ->searchable(),
                Tables\Columns\BadgeColumn::make('type')
                    ->label('Tipo')
                    ->colors([
                        'primary' => 'both',
                        'success' => 'entrance',
                        'warning' => 'exit',
                    ]),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'success' => 'online',
                        'danger' => 'offline',
                        'warning' => 'maintenance',
                    ]),
                Tables\Columns\TextColumn::make('access_groups_count')
                    ->label('Grupos de Acesso')
                    ->counts('accessGroups'),
                Tables\Columns\TextColumn::make('last_sync')
                    ->label('Última Sincronização')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Tipo')
                    ->options([
                        'entrance' => 'Entrada',
                        'exit' => 'Saída',
                        'both' => 'Entrada e Saída',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'online' => 'Online',
                        'offline' => 'Offline',
                        'maintenance' => 'Manutenção',
                    ]),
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
            'index' => Pages\ListDevices::route('/'),
            'create' => Pages\CreateDevice::route('/create'),
            'edit' => Pages\EditDevice::route('/{record}/edit'),
        ];
    }
}
