<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\ImpactReportController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\VolunteerController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\PayMobWebhookController;
use Illuminate\Support\Facades\Route;

// Public auth routes
Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);

// Webhook routes (public, no auth)
Route::post('webhooks/stripe', [StripeWebhookController::class, 'handle']);
Route::post('webhooks/paymob', [PayMobWebhookController::class, 'handle']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/user', [AuthController::class, 'user']);

    // Campaigns
    Route::apiResource('campaigns', CampaignController::class);

    // Donations
    Route::apiResource('donations', DonationController::class, ['only' => ['index', 'show', 'store']]);
    Route::post('donations/{donation}/refund', [DonationController::class, 'refund']);
    Route::get('my-donations', [DonationController::class, 'userDonations']);

    // Subscriptions
    Route::apiResource('subscriptions', SubscriptionController::class, ['only' => ['index', 'show', 'store']]);
    Route::post('subscriptions/{subscription}/pause', [SubscriptionController::class, 'pause']);
    Route::post('subscriptions/{subscription}/resume', [SubscriptionController::class, 'resume']);
    Route::post('subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel']);

    // Volunteering
    Route::post('campaigns/{campaign}/volunteer', [VolunteerController::class, 'register']);
    Route::post('campaigns/{campaign}/schedule-work', [VolunteerController::class, 'scheduleWork']);
    Route::post('volunteer-schedules/{volunteerSchedule}/complete', [VolunteerController::class, 'completeSchedule']);
    Route::get('my-volunteering', [VolunteerController::class, 'userVolunteering']);
    Route::get('campaigns/{campaign}/volunteers', [VolunteerController::class, 'campaignVolunteers']);

    // Impact Reports
    Route::post('campaigns/{campaign}/impact-reports', [ImpactReportController::class, 'store']);
    Route::get('impact-reports/{impactReport}', [ImpactReportController::class, 'show']);
    Route::put('impact-reports/{impactReport}', [ImpactReportController::class, 'update']);
    Route::get('campaigns/{campaign}/impact-reports', [ImpactReportController::class, 'campaignReports']);

    // Certificates
    Route::get('my-certificates', [CertificateController::class, 'userCertificates']);
    Route::get('certificates/{certificate}', [CertificateController::class, 'show']);
    Route::post('certificates/{certificate}/download', [CertificateController::class, 'download']);
});
