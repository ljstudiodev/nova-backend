<?php

namespace App\Models;

use App\Actions\Implementation\NotificationActions\AccountRecoveryAction;
use App\Enums\NotificationChannel;
use App\Events\NotificationEvent;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject, MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles, SoftDeletes;

    protected $guard_name = 'api';
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'tenant_id',
        'customer_id',
        'user_doc',
        'phone',
        'professional_register',
        'is_contact_public',
        'voucher'
    ];

    protected $casts = [
        'is_contact_public' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'password_changed_at' => 'datetime'
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->exists && $user->isDirty('password')) {
                $user->password_changed_at = now();
            }
        });
    }

    public function getJWTIdentifier(){
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->getRoleNames()->first(),
            'tenant_id' => $this->tenant_id
        ];
    }

    /** Mesma relação de courses(), incluindo cursos excluídos (soft delete); pode ser carregada com with(). */
    public function coursesWithTrashed(){
        return $this->courses()->withTrashed();
    }

    public function courses(){
        return $this->belongsToMany(
            Course::class,
            'user_has_courses',
            'user_id',
            'course_id'
        )->using(UserCoursePivot::class)
        ->wherePivotNull('deleted_at')
        ->withPivot([
            'vendor_id',
            'completed_at'
        ])->withTimestamps();
    }

    public function coursesWithInactive(){
        return $this->belongsToMany(
            Course::class,
            'user_has_courses',
            'user_id',
            'course_id'
        )->using(UserCoursePivot::class);
    }

    public function courseInstructor(){
        return $this->hasMany(Course::class, 'instructor_id')->where('courses.is_active', true);
    }

    public function customer(){
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function groups(){
        return $this->belongsToMany(
            Group::class,
            'user_has_groups',
            'user_id',
            'group_id'
        )->withTimestamps();
    }

    public function socialAccounts(){
        return $this->hasMany(SocialAccount::class, 'user_id');
    }

    public function signature(){
        return $this->hasOne(UserSignature::class, 'user_id');
    }

    public function exams(){
        return $this->hasMany(Exam::class, 'created_by');
    }

    public function tenant(){
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function wishList()
    {
        return $this->hasMany(UserWishList::class, 'user_id');
    }

    public function achievements()
    {
        return $this->belongsToMany(Achievement::class, 'user_has_achievements', 'user_id', 'achievement_id')
            ->withPivot(['seen_at', 'created_at']);
    }

    public function trails(){
        return $this->hasMany(Trail::class, 'created_by');
    }

    public function examAttempts(){
        return $this->hasMany(ExamAttempt::class, 'user_id');
    }

    public function newslettersActive(){
        return $this->hasMany(Newsletter::class, 'user_id')->where('newsletters.is_active', true);
    }

    public function activities(){
        return $this->hasManyThrough(Activity::class, UserProgress::class, 'user_id', 'user_progress_id');
    }

    public function subscriptionsPublisher(){
        return $this->hasMany(Subscription::class, 'publisher_id');
    }

    public function subscriptionsFollower(){
        return $this->hasMany(Subscription::class, 'subscriber_id');
    }

    public function sendPasswordResetNotification($token): void{
        NotificationEvent::dispatch([
            'userNotifiable' => $this,
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => app(AccountRecoveryAction::class),
            'content' => [
                'recovery_token' => $token,
                'action_url' => config('app.frontend_url') . '/reset-password?token=' . $token . '&email=' . urlencode($this->email),
            ],
        ]);
    }
}
