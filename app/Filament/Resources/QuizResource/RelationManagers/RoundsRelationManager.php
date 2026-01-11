<?php

namespace App\Filament\Resources\QuizResource\RelationManagers;

use App\Models\Team;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RoundsRelationManager extends RelationManager
{
    protected static string $relationship = 'rounds';

    protected static ?string $title = 'Rounds';

    protected static string | \BackedEnum | null $icon = 'heroicon-o-clock';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Round Details')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Round name (e.g., "Round 1", "Rapid Fire")'),
                        Select::make('type')
                            ->options([
                                'normal' => 'Normal Round',
                                'rapid_fire' => 'Rapid Fire Round',
                            ])
                            ->default('normal')
                            ->required()
                            ->live()
                            ->helperText(fn ($get) => match ($get('type')) {
                                'normal' => 'Primary team gets X seconds, passed team gets Y seconds per question',
                                'rapid_fire' => 'Each team gets a total time bank for multiple questions',
                                default => '',
                            }),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->default(0)
                            ->label('Order'),
                    ])
                    ->columns(3),

                Section::make('Timer Configuration')
                    ->schema([
                        TextInput::make('primary_time')
                            ->label('Primary Time (seconds)')
                            ->numeric()
                            ->default(30)
                            ->required()
                            ->minValue(5)
                            ->maxValue(300)
                            ->helperText('Time for the answering team')
                            ->visible(fn ($get) => $get('type') === 'normal'),
                        TextInput::make('passed_time')
                            ->label('Passed Time (seconds)')
                            ->numeric()
                            ->default(15)
                            ->required()
                            ->minValue(5)
                            ->maxValue(300)
                            ->helperText('Time when question is passed to another team')
                            ->visible(fn ($get) => $get('type') === 'normal'),
                        TextInput::make('rapid_fire_time')
                            ->label('Total Time per Team (seconds)')
                            ->numeric()
                            ->default(60)
                            ->required()
                            ->minValue(10)
                            ->maxValue(600)
                            ->helperText('Total time bank for rapid fire questions')
                            ->visible(fn ($get) => $get('type') === 'rapid_fire'),
                    ])
                    ->columns(2),

                Section::make('Participating Teams')
                    ->schema([
                        CheckboxList::make('teams')
                            ->relationship('teams', 'name')
                            ->options(function () {
                                return Team::where('quiz_id', $this->ownerRecord->id)
                                    ->orderBy('sort_order')
                                    ->pluck('name', 'id');
                            })
                            ->columns(2)
                            ->helperText('Select teams that will participate in this round'),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'normal' => 'info',
                        'rapid_fire' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'normal' => 'Normal',
                        'rapid_fire' => 'Rapid Fire',
                        default => $state,
                    }),
                TextColumn::make('timer_config')
                    ->label('Timer')
                    ->state(function ($record) {
                        if ($record->type === 'rapid_fire') {
                            return "{$record->rapid_fire_time}s total";
                        }
                        return "{$record->primary_time}s / {$record->passed_time}s";
                    })
                    ->badge()
                    ->color('success'),
                TextColumn::make('teams_count')
                    ->label('Teams')
                    ->counts('teams')
                    ->badge()
                    ->color('primary'),
            ])
            ->filters([])
            ->headerActions([
                CreateAction::make(),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                DeleteBulkAction::make(),
            ]);
    }
}
