<?php
Route::get('/fast-entry', \App\Livewire\FastEntry::class)
    ->middleware(['auth'])
    ->name('fast-entry');
