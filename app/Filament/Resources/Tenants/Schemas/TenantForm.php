<?php

namespace App\Filament\Resources\Tenants\Schemas;

use App\Models\Tenant;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class TenantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Empresa')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nome')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, ?string $state, string $operation): void {
                                if ($operation === 'create') {
                                    $set('id', Str::slug((string) $state));
                                }
                            }),

                        TextInput::make('id')
                            ->label('Identificador (URL)')
                            ->helperText('Usado no endereço do painel: /app/identificador. Não pode ser alterado depois.')
                            ->required()
                            ->maxLength(50)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->validationMessages(['regex' => 'Use só letras minúsculas, números e hífens.'])
                            ->unique(table: Tenant::class, column: 'id', ignoreRecord: true)
                            ->disabledOn('edit'),
                    ]),

                Section::make('Administrador da empresa')
                    ->description('Primeiro usuário, criado dentro do banco de dados da empresa.')
                    ->columns(2)
                    ->visibleOn('create')
                    ->schema([
                        TextInput::make('admin_name')
                            ->label('Nome')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('admin_email')
                            ->label('E-mail')
                            ->email()
                            ->required()
                            ->maxLength(255),

                        TextInput::make('admin_password')
                            ->label('Senha')
                            ->password()
                            ->revealable()
                            ->required()
                            ->minLength(8),
                    ]),
            ]);
    }
}
