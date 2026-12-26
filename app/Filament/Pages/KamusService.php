<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class KamusService extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static string $view = 'filament.pages.kamus-service';

    protected static ?string $navigationLabel = 'Kamus Service';

    protected static ?string $title = 'Kamus Service';

    protected static ?string $slug = 'kamus-service';

    protected static ?string $navigationGroup = 'Service';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return Auth::check();
    }
}
