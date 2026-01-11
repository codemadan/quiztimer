<?php

namespace App\Filament\Resources\QuizResource\Pages;

use App\Filament\Resources\QuizResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditQuiz extends EditRecord
{
    protected static string $resource = QuizResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('timer')
                ->label('Run Timer')
                ->icon('heroicon-o-play')
                ->color('success')
                ->url(fn () => route('quiz.timer', $this->record)),
            Actions\DeleteAction::make(),
        ];
    }
}

