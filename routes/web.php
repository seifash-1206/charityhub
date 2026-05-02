<?php

use App\Http\Controllers\PublicCampaignController;
use App\Http\Controllers\PublicImpactReportController;
use App\Http\Controllers\PublicVolunteerController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('public.home');
})->name('home');

Route::get('/campaigns', [PublicCampaignController::class, 'index'])->name('campaigns.index');
Route::get('/campaigns/{slug}', [PublicCampaignController::class, 'show'])->name('campaigns.show');
Route::get('/campaigns/{slug}/donate', [PublicCampaignController::class, 'donationForm'])->name('campaigns.donate');

Route::get('/campaigns/{slug}/impact-reports', [PublicImpactReportController::class, 'index'])->name('impact-reports.index');
Route::get('/campaigns/{slug}/impact-reports/{id}', [PublicImpactReportController::class, 'show'])->name('impact-reports.show');

Route::get('/campaigns/{slug}/volunteer', [PublicVolunteerController::class, 'register'])->name('volunteer.register');
Route::get('/campaigns/{slug}/volunteer/schedule', [PublicVolunteerController::class, 'schedule'])->name('volunteer.schedule');
