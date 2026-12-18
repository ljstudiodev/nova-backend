<?php

use App\Enums\RoleNames;
use App\Http\Controllers\Implementation\Achievement\AchievementController;
use App\Http\Controllers\Implementation\Achievement\AchievementCriteriaController;
use App\Http\Controllers\Implementation\ActivityController;
use App\Http\Controllers\Implementation\Auth\AuthController;
use App\Http\Controllers\Implementation\Auth\SocialAuthController;
use App\Http\Controllers\Implementation\Auth\PasswordResetController;
use App\Http\Controllers\Implementation\Azure\AzureBlobSasGeneratorController;
use App\Http\Controllers\Implementation\Azure\AzureBlobWebhookController;
use App\Http\Controllers\Implementation\CertificateController;
use App\Http\Controllers\Implementation\CountryController;
use App\Http\Controllers\Implementation\Course\CourseController;
use App\Http\Controllers\Implementation\Course\CoursesByUserPreferenceController;
use App\Http\Controllers\Implementation\CustomerController;
use App\Http\Controllers\Implementation\DashboardController;
use App\Http\Controllers\Implementation\EntityController;
use App\Http\Controllers\Implementation\Exam\ExamAttemptController;
use App\Http\Controllers\Implementation\Exam\ExamController;
use App\Http\Controllers\Implementation\Exam\ExamQuestionController;
use App\Http\Controllers\Implementation\GroupController;
use App\Http\Controllers\Implementation\ApiExceptionController;
use App\Http\Controllers\Implementation\LessonController;
use App\Http\Controllers\Implementation\NewsletterController;
use App\Http\Controllers\Implementation\NfseController;
use App\Http\Controllers\Implementation\NodeController;
use App\Http\Controllers\Implementation\Payment\PaymentAuthenticationController;
use App\Http\Controllers\Implementation\Payment\PaymentCancellationController;
use App\Http\Controllers\Implementation\Payment\PaymentCardController;
use App\Http\Controllers\Implementation\Payment\PaymentOfflineController;
use App\Http\Controllers\Implementation\Payment\PaymentQueryController;
use App\Http\Controllers\Implementation\Payment\PaymentWebhookController;
use App\Http\Controllers\Implementation\Payment\PaymentWebhookNotificationController;
use App\Http\Controllers\Implementation\PreferenceController;
use App\Http\Controllers\Implementation\SubscriptionController;
use App\Http\Controllers\Implementation\TenantController;
use App\Http\Controllers\Implementation\TrailController;
use App\Http\Controllers\Implementation\TrainingController;
use App\Http\Controllers\Implementation\User\UserAchievementController;
use App\Http\Controllers\Implementation\User\UserController;
use App\Http\Controllers\Implementation\User\UserCoursesController;
use App\Http\Controllers\Implementation\User\UserProgressController;
use App\Http\Controllers\Implementation\User\UserWishListController;
use Illuminate\Support\Facades\Route;

Route::get('/certificate-by-hash/{certificate_hash}', [CertificateController::class, 'generateCertificatePublic'])->middleware('throttle:public-ip');
Route::get('/countries', [CountryController::class, 'getCountries'])->middleware('throttle:public-ip');
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])->name('verification.verify')->middleware('signed')->middleware('throttle:public-ip');
Route::post('/email/resend', [AuthController::class, 'resend'])->middleware(['throttle:public-email','throttle:public-ip']);
Route::post('/login', [AuthController::class, 'login'])->middleware(['throttle:public-email','throttle:public-ip']);
Route::get('/public/entities/list', [EntityController::class, 'publicList'])->middleware('throttle:public-ip');
Route::get('/public/courses/list', [CourseController::class, 'publicList'])->middleware('throttle:public-ip');
Route::get('/public/courses/most-acquired-courses', [CourseController::class, 'publicGetMostAcquiredCourses'])->middleware('throttle:public-ip');
Route::get('/public/courses/{id}', [CourseController::class, 'publicShow'])->middleware('throttle:public-ip');
Route::group(['prefix' => 'auth/{provider}', 'where' => ['provider' => 'google|microsoft'], 'middleware' => ['throttle:public-ip']], function () {
    Route::get('redirect', [SocialAuthController::class, 'redirect']);
    Route::get('callback', [SocialAuthController::class, 'callback']);
    Route::post('exchange', [SocialAuthController::class, 'exchange']);
    Route::post('complete', [SocialAuthController::class, 'complete']);
});
Route::post('/register', [AuthController::class, 'register'])->middleware(['throttle:public-email','throttle:public-ip']);
Route::get('/tenant/default', [TenantController::class, 'getDefault']);
Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->middleware('throttle:public-email');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetPassword'])->middleware('throttle:public-email');


Route::group(['prefix' => 'webhooks'], function (){
    Route::post('azure-blob/{secret}', [AzureBlobWebhookController::class, 'azureBlobWebhookTriggered']);
    Route::post('getnet', [PaymentWebhookNotificationController::class, 'receive']);

    Route::group(['prefix' => 'notaas'], function (){
        Route::post('issued', [NfseController::class, 'issuedWebhook']);
        Route::post('canceled', [NfseController::class, 'canceledWebhook']);
        Route::post('doc_ready', [NfseController::class, 'docReadyWebhook']);
        Route::post('error', [NfseController::class, 'errorWebhook']);
    });
});

Route::group(['middleware' => ['auth', 'manager-requirement', 'director-requirement', 'throttle:authenticated']], function() {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/auth/{provider}/link', [SocialAuthController::class, 'startLink'])->where('provider', 'google|microsoft');
    Route::post('/auth/{provider}/link/confirm', [SocialAuthController::class, 'confirmLink'])->where('provider', 'google|microsoft');
    Route::post('/refresh', [AuthController::class, 'refresh'])->middleware('jwt.refresh');

    Route::group(['prefix' => 'activities'], function (){
        Route::get('list', [ActivityController::class, 'list'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::TRAINER->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::STUDENT->value.'|'.
            RoleNames::ADMIN->value
        );
    });

    Route::group(['prefix' => 'achievements'], function (){
        Route::get('list', [AchievementController::class, 'list']);
        Route::get('{id}', [AchievementController::class, 'show']);
        Route::post('create', [AchievementController::class, 'create'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::patch('{id}', [AchievementController::class, 'update'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::put('{id}/seen-at', [AchievementController::class, 'updateSeenAt'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::STUDENT->value
        );
        Route::delete('{id}', [AchievementController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::post('{id}/restore', [AchievementController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
    });

    Route::group(['prefix' => 'achievements-criteria'], function (){
        Route::get('list', [AchievementCriteriaController::class, 'list'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::get('{id}', [AchievementCriteriaController::class, 'show'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::post('create', [AchievementCriteriaController::class, 'create'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::patch('{id}', [AchievementCriteriaController::class, 'update'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::delete('{id}', [AchievementCriteriaController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::post('{id}/restore', [AchievementCriteriaController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
    });

    Route::group(['prefix' => 'azure-sas-validator'], function (){
        Route::post('read', [AzureBlobSasGeneratorController::class, 'validateBeforeReadBlob']);
        Route::post('attachment', [AzureBlobSasGeneratorController::class, 'validateBeforeUploadAttachment'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::post('image', [AzureBlobSasGeneratorController::class, 'validateBeforeUploadImage'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::MANAGER->value
        );
        Route::post('video', [AzureBlobSasGeneratorController::class, 'validateBeforeUploadVideo'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::post('video-intro', [AzureBlobSasGeneratorController::class, 'validateBeforeUploadVideoIntro'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::post('icon', [AzureBlobSasGeneratorController::class, 'validateBeforeUploadIcon'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::post('delete', [AzureBlobSasGeneratorController::class, 'validateBeforeDeleteBlob'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
    });

    Route::group(['prefix' => 'certificate'], function () {
        Route::get('get-certificate/{id}', [CertificateController::class, 'generateCertificate'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::TRAINER->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::STUDENT->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::get('list', [CertificateController::class, 'list'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::TRAINER->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::STUDENT->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::get('{id}', [CertificateController::class, 'show'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::TRAINER->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::patch('{id}', [CertificateController::class, 'update'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::TRAINER->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::delete('{id}', [CertificateController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::TRAINER->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::post('{id}/restore', [CertificateController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::TRAINER->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::ADMIN->value
        );
    });

    Route::group(['prefix' => 'courses'], function (){
        Route::get('list', [CourseController::class, 'list']);
        Route::get('by-user-preferences', [CoursesByUserPreferenceController::class, 'list']);
        Route::get('most-acquired-courses', [CourseController::class, 'getMostAcquiredCourses']);
        Route::get('{id}', [CourseController::class, 'show']);
        Route::post('create', [CourseController::class, 'create'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::patch('{id}', [CourseController::class, 'update'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::delete('{id}', [CourseController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::post('{id}/restore', [CourseController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
    });

    Route::group(['prefix' => 'customers'], function (){
        Route::get('list', [CustomerController::class, 'list'])->middleware(
            'role:'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::get('{id}', [CustomerController::class, 'show'])->middleware(
            'role:'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::MANAGER->value
        );
        Route::post('create', [CustomerController::class, 'create'])->middleware(
            'role:'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::patch('{id}', [CustomerController::class, 'update'])->middleware(
            'role:'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::MANAGER->value
        );
        Route::delete('{id}', [CustomerController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::post('{id}/restore', [CustomerController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
    });

    Route::group(['prefix' => 'dashboard'], function (){
        Route::get('stats', [DashboardController::class, 'getStats'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::TRAINER->value

        );
        Route::get('enrollments-by-month', [DashboardController::class, 'getEnrollmentsByMonth'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::get('most-completed-courses', [DashboardController::class, 'getMostCompletedCourses'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::get('user-activity-by-month', [DashboardController::class, 'getUserActivityByMonth'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::TRAINER->value
        );
    });

    Route::group(['prefix' => 'entities'], function (){
        Route::get('list', [EntityController::class, 'list']);
        Route::get('{id}', [EntityController::class, 'show'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value
        );
        Route::post('create', [EntityController::class, 'create'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value
        );
        Route::post('{id}', [EntityController::class, 'update'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value
        );
        Route::delete('{id}', [EntityController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value
        );
        Route::post('{id}/restore', [EntityController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value
        );
    });

    Route::group(['prefix' => 'exams'], function (){
        Route::get('list', [ExamController::class, 'list'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::get('{id}', [ExamController::class, 'show'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::TRAINER->value.'|'.
            RoleNames::STUDENT->value
        );
        Route::post('create', [ExamController::class, 'create'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::patch('{id}', [ExamController::class, 'update'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::delete('{id}', [ExamController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::post('{id}/restore', [ExamController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::TRAINER->value
        );
    });

    Route::group(['prefix' => 'exam-attempts'], function (){
        Route::get('list', [ExamAttemptController::class, 'list']);
        Route::get('{id}', [ExamAttemptController::class, 'show']);
        Route::post('create', [ExamAttemptController::class, 'create']);
        Route::patch('{id}', [ExamAttemptController::class, 'update']);
        Route::delete('{id}', [ExamAttemptController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::TRAINER->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::DIRECTOR->value
        );
        Route::post('{id}/restore', [ExamAttemptController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::TRAINER->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::DIRECTOR->value
        );
    });

    Route::group(['prefix' => 'exam-questions'], function (){
        Route::get('list', [ExamQuestionController::class, 'list'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::get('{id}', [ExamQuestionController::class, 'show'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::post('create', [ExamQuestionController::class, 'create'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::patch('{id}', [ExamQuestionController::class, 'update'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::delete('{id}', [ExamQuestionController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::post('{id}/restore', [ExamQuestionController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
    });

    Route::group(['prefix' => 'groups'], function (){
        Route::get('list', [GroupController::class, 'list'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::get('{id}', [GroupController::class, 'show'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::post('create', [GroupController::class, 'create'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::put('{id}', [GroupController::class, 'update'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::delete('{id}', [GroupController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::post('{id}/restore', [GroupController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
    });

    Route::group(['prefix' => 'api-exceptions'], function (){
        Route::get('list', [ApiExceptionController::class, 'list'])->middleware(
            'role:' . RoleNames::DEVELOPER->value
        );
    });

    Route::group(['prefix' => 'lessons'], function (){
        Route::get('list', [LessonController::class, 'list']);
        Route::get('{id}', [LessonController::class, 'show']);
        Route::post('create', [LessonController::class, 'create'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::post('{id}', [LessonController::class, 'update'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::delete('{id}', [LessonController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::post('{id}/restore', [LessonController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
    });

    Route::group(['prefix' => 'newsletters'], function (){
        Route::get('list', [NewsletterController::class, 'list']);
        Route::get('{id}', [NewsletterController::class, 'show']);
        Route::post('create', [NewsletterController::class, 'create'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::MANAGER->value
        );
        Route::patch('{id}', [NewsletterController::class, 'update'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::MANAGER->value
        );
        Route::delete('{id}', [NewsletterController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::MANAGER->value
        );
        Route::post('{id}/restore', [NewsletterController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::MANAGER->value
        );
    });

    Route::group(['prefix' => 'nodes'], function (){
        Route::get('list', [NodeController::class, 'list']);
        Route::get('{id}', [NodeController::class, 'show']);
        Route::post('create', [NodeController::class, 'create'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::patch('{id}', [NodeController::class, 'update'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::delete('{id}', [NodeController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::post('{id}/restore', [NodeController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::TRAINER->value
        );
    });

    Route::group(['prefix' => 'payments'], function (){
        Route::get('list', [PaymentQueryController::class, 'list']);
        Route::get('{id}', [PaymentQueryController::class, 'showByTransaction']);
        Route::get('idempotency/{idempotency_key}', [PaymentQueryController::class, 'showByIdempotencyKey']);
        Route::post('card', [PaymentCardController::class, 'createAuthorization']);
        // antes de {id}, senão "invoice" é lido como id no cancelamento
        Route::post('invoice', [PaymentOfflineController::class, 'invoice']);
        Route::post('pix', [PaymentOfflineController::class, 'pix']);
        Route::post('{id}', [PaymentCancellationController::class, 'cancel']);
        Route::post('{id}/capture', [PaymentCardController::class, 'capture'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::patch('{id}', [PaymentCardController::class, 'adjustment'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
    });

    Route::group(['prefix' => 'payments-authentication'], function (){
        Route::post('init3DS', [PaymentAuthenticationController::class, 'init3DS']);
        Route::post('continue3DS', [PaymentAuthenticationController::class, 'continue3DS']);
        Route::post('validate3DS', [PaymentAuthenticationController::class, 'validate3DS']);
    });

    // inscrições valem para a conta inteira na Getnet
    Route::group(['prefix' => 'payments-webhooks/subscriptions', 'middleware' => 'role:'.RoleNames::DEVELOPER->value.'|'.RoleNames::ADMIN->value], function (){
        Route::get('/', [PaymentWebhookController::class, 'getListSubscribedEvents']);
        Route::post('/', [PaymentWebhookController::class, 'subscribe']);
        Route::get('{event_name}', [PaymentWebhookController::class, 'getSubscription']);
        Route::delete('{event_name}', [PaymentWebhookController::class, 'unsubscribe']);
        Route::get('{event_name}/events', [PaymentWebhookController::class, 'getListAllSubscriptions']);
        Route::patch('{event_name}/events/{event_id}', [PaymentWebhookController::class, 'resendNotificationEvent']);
    });

    Route::group(['prefix' => 'nfse'], function (){
        Route::get('list', [NfseController::class, 'list']);
        Route::get('{invoice_id}', [NfseController::class, 'show']);
        Route::post('{invoice_id}', [NfseController::class, 'cancel'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
    });

    Route::group(['prefix' => 'preferences'], function (){
        Route::get('list', [PreferenceController::class, 'list']);
        Route::get('training-types', [PreferenceController::class, 'getTrainingTypes']);
        Route::get('{id}', [PreferenceController::class, 'show']);
        Route::post('create', [PreferenceController::class, 'create']);
        Route::post('batch', [PreferenceController::class, 'createBatch']);
        Route::patch('{id}', [PreferenceController::class, 'update']);
        Route::delete('{id}', [PreferenceController::class, 'delete']);
        Route::post('{id}/restore', [PreferenceController::class, 'restore']);
    });

    Route::group(['prefix' => 'subscriptions'], function (){
        Route::get('list', [SubscriptionController::class, 'list']);
        Route::get('{id}', [SubscriptionController::class, 'show']);
        Route::post('create', [SubscriptionController::class, 'create']);
        Route::patch('{id}', [SubscriptionController::class, 'update']);
        Route::delete('{id}', [SubscriptionController::class, 'delete']);
    });

    Route::group(['prefix' => 'tenants'], function (){
        Route::get('list', [TenantController::class, 'list'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::get('{id}', [TenantController::class, 'show'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::post('create', [TenantController::class, 'create'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::patch('{id}', [TenantController::class, 'update'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::delete('{id}', [TenantController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::post('{id}/restore', [TenantController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::get('user/{id}', [TenantController::class, 'getTenantByUserId'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::post('change-default-tenant/{id}', [TenantController::class, 'changeDefaultTenant'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
    });

    Route::group(['prefix' => 'trails'], function (){
        Route::get('list', [TrailController::class, 'list']);
        Route::get('public-list', [TrailController::class, 'publicList']);
        Route::get('{id}', [TrailController::class, 'show']);
        Route::post('create', [TrailController::class, 'create']);
        Route::patch('{id}', [TrailController::class, 'update']);
        Route::delete('{id}', [TrailController::class, 'delete']);
        Route::post('{id}/restore', [TrailController::class, 'restore']);
    });

    Route::group(['prefix' => 'trainings'], function (){
        Route::get('list', [TrainingController::class, 'list']);
        Route::get('{id}', [TrainingController::class, 'show']);
        Route::post('create', [TrainingController::class, 'create'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::patch('{id}', [TrainingController::class, 'update'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::delete('{id}', [TrainingController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::post('{id}/restore', [TrainingController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
    });

    Route::group(['prefix' => 'users'], function (){
        Route::get('list', [UserController::class, 'list'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::DIRECTOR->value.'|'.
            RoleNames::TRAINER->value
        );
        Route::get('{id}', [UserController::class, 'show']);
        Route::get('profile/{id}', [UserController::class, 'profile']);
        Route::post('create', [UserController::class, 'create'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::DIRECTOR->value
        );
        Route::patch('{id}', [UserController::class, 'update']);
        Route::delete('{id}', [UserController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::DIRECTOR->value
        );
        Route::delete('{id}/hard-delete', [UserController::class, 'hardDelete'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::post('{id}/restore', [UserController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::MANAGER->value.'|'.
            RoleNames::DIRECTOR->value
        );
        Route::get('{id}/trainings', [UserCoursesController::class, 'getUserCoursesTrainings']);
        Route::get('{id}/courses', [UserCoursesController::class, 'getUserCourses']);
    });

    Route::group(['prefix' => 'user-achievements'], function () {
        Route::get('progress', [UserAchievementController::class, 'getUserAchievementsProgress'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value.'|'.
            RoleNames::STUDENT->value
        );
    });

    Route::group(['prefix' => 'users-progress'], function (){
        Route::get('list', [UserProgressController::class, 'list']);
        Route::get('{id}', [UserProgressController::class, 'show']);
        Route::post('create', [UserProgressController::class, 'create']);
        Route::patch('{id}', [UserProgressController::class, 'update']);
        Route::delete('{id}', [UserProgressController::class, 'delete'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
        Route::post('{id}/restore', [UserProgressController::class, 'restore'])->middleware(
            'role:'.
            RoleNames::DEVELOPER->value.'|'.
            RoleNames::ADMIN->value
        );
    });

    Route::group(['prefix' => 'user-wish-lists'], function (){
        Route::get('list', [UserWishListController::class, 'list']);
        Route::get('{id}', [UserWishListController::class, 'show']);
        Route::post('create', [UserWishListController::class, 'create']);
        Route::delete('{id}', [UserWishListController::class, 'delete']);
        Route::post('{id}/restore', [UserWishListController::class, 'restore']);
    });
});
