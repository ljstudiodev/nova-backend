<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\ActivityRepositoryDTO;
use App\Models\Activity;
use App\Repositories\Contracts\ActivityRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ActivityRepository implements ActivityRepositoryInterface
{
    private Activity $activityModel;
    private const RELATIONS = ['exam_attempt.user', 'user_progress.user', 'payment'];
    public function __construct(Activity $activityModel)
    {
        $this->activityModel = $activityModel;
    }

    public function getActivities(ActivityRepositoryDTO $dto): Collection|LengthAwarePaginator
    {
        $query = $this->activityModel
            ->with(self::RELATIONS)
            ->when($dto->activity_type, function ($query) use ($dto) {
                if (is_array($dto->activity_type)) {
                    $query->whereIn('activity_type', $dto->activity_type);
                } else {
                    $query->where('activity_type', $dto->activity_type);
                }
            })
            ->when($dto->exam_attempt_id, function ($query) use ($dto) {
                if (is_array($dto->exam_attempt_id)) {
                    $query->whereIn('exam_attempt_id', $dto->exam_attempt_id);
                } else {
                    $query->where('exam_attempt_id', $dto->exam_attempt_id);
                }
            })
            ->when($dto->user_progress_id, function ($query) use ($dto) {
                if (is_array($dto->user_progress_id)) {
                    $query->whereIn('user_progress_id', $dto->user_progress_id);
                } else {
                    $query->where('user_progress_id', $dto->user_progress_id);
                }
            })
            ->when($dto->payment_id, function ($query) use ($dto) {
                if (is_array($dto->payment_id)) {
                    $query->whereIn('payment_id', $dto->payment_id);
                } else {
                    $query->where('payment_id', $dto->payment_id);
                }
            })
            ->when($dto->ip_address, function ($query) use ($dto) {
                $query->where('ip_address', $dto->ip_address);
            })
            ->when($dto->browser, function ($query) use ($dto) {
                $query->where('browser', $dto->browser);
            })
            ->when($dto->os, function ($query) use ($dto) {
                $query->where('os', $dto->os);
            })
            ->when($dto->device_type, function ($query) use ($dto) {
                $query->where('device_type', $dto->device_type);
            })
            ->when($dto->device, function ($query) use ($dto) {
                $query->where('device', $dto->device);
            })
            ->when($dto->robot, function ($query) use ($dto) {
                $query->where('robot', $dto->robot);
            })
            ->when($dto->created_at, function ($query) use ($dto){
                $query->whereBetween('created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto){
                $query->whereBetween('updated_at', $dto->updated_at);
            })
            ->when($dto->customer_id, function ($query) use ($dto) {
                $query->where(function ($query) use ($dto) {
                    $query->whereHas('exam_attempt', function ($query) use ($dto) {
                        $query->whereHas('user', function ($query) use ($dto){
                            if (is_array($dto->customer_id)) {
                                $query->whereIn('customer_id', $dto->customer_id);
                            } else {
                                $query->where('customer_id', $dto->customer_id);
                            }
                        });
                    })->orWhereHas('user_progress', function ($query) use ($dto) {
                        $query->whereHas('user', function ($query) use ($dto){
                            if (is_array($dto->customer_id)) {
                                $query->whereIn('customer_id', $dto->customer_id);
                            } else {
                                $query->where('customer_id', $dto->customer_id);
                            }
                        });
                    })->orWhereHas('payment', function ($query) use ($dto) {
                        $query->whereHas('user', function ($query) use ($dto){
                            if (is_array($dto->customer_id)) {
                                $query->whereIn('customer_id', $dto->customer_id);
                            } else {
                                $query->where('customer_id', $dto->customer_id);
                            }
                        });
                    });
                });
            })
            ->when($dto->user_id, function ($query) use ($dto) {
                $query->where(function ($query) use ($dto) {
                    $query->whereHas('exam_attempt', function ($query) use ($dto) {
                        if (is_array($dto->user_id)) {
                            $query->whereIn('user_id', $dto->user_id);
                        } else {
                            $query->where('user_id', $dto->user_id);
                        }
                    })->orWhereHas('user_progress', function ($query) use ($dto) {
                        if (is_array($dto->user_id)) {
                            $query->whereIn('user_id', $dto->user_id);
                        } else {
                            $query->where('user_id', $dto->user_id);
                        }
                    })->orWhereHas('payment', function ($query) use ($dto) {
                        if (is_array($dto->user_id)) {
                            $query->whereIn('user_id', $dto->user_id);
                        } else {
                            $query->where('user_id', $dto->user_id);
                        }
                    });
                });
            })
            ->when($dto->tenant_id, function ($query) use ($dto) {
                $query->where(function ($query) use ($dto) {
                    $query->whereHas('exam_attempt', function ($query) use ($dto) {
                        $query->whereHas('user', function ($query) use ($dto){
                            if (is_array($dto->tenant_id)){
                                $query->whereIn('tenant_id', $dto->tenant_id);
                            } else {
                                $query->where('tenant_id', $dto->tenant_id);
                            }
                        });
                    })->orWhereHas('user_progress', function ($query) use ($dto) {
                        $query->whereHas('user', function ($query) use ($dto){
                            if (is_array($dto->tenant_id)){
                                $query->whereIn('tenant_id', $dto->tenant_id);
                            } else {
                                $query->where('tenant_id', $dto->tenant_id);
                            }
                        });
                    })->orWhereHas('payment', function ($query) use ($dto) {
                        $query->whereHas('user', function ($query) use ($dto){
                            if (is_array($dto->tenant_id)){
                                $query->whereIn('tenant_id', $dto->tenant_id);
                            } else {
                                $query->where('tenant_id', $dto->tenant_id);
                            }
                        });
                    });
                });
            })
            ->when($dto->instructor_id, function ($query) use ($dto) {
                $query->where(function ($query) use ($dto) {
                    $query->whereHas('exam_attempt', function ($query) use ($dto) {
                        $query->whereHas('user', function ($query) use ($dto){
                            $query->whereHas('courses', function ($query) use ($dto){
                                if (is_array($dto->instructor_id)){
                                    $query->whereIn('instructor_id', $dto->instructor_id);
                                } else {
                                    $query->where('instructor_id', $dto->instructor_id);
                                }
                            });
                        });
                    })->orWhereHas('user_progress', function ($query) use ($dto) {
                        $query->whereHas('user', function ($query) use ($dto){
                            $query->whereHas('courses', function ($query) use ($dto){
                                if (is_array($dto->instructor_id)){
                                    $query->whereIn('instructor_id', $dto->instructor_id);
                                } else {
                                    $query->where('instructor_id', $dto->instructor_id);
                                }
                            });
                        });
                    })->orWhereHas('payment', function ($query) use ($dto) {
                        $query->whereHas('user', function ($query) use ($dto){
                            $query->whereHas('courses', function ($query) use ($dto){
                                if (is_array($dto->instructor_id)){
                                    $query->whereIn('instructor_id', $dto->instructor_id);
                                } else {
                                    $query->where('instructor_id', $dto->instructor_id);
                                }
                            });
                        });
                    });
                });
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection->value ?? 'asc');

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    public function create(ActivityRepositoryDTO $dto): Activity
    {
        return $this->activityModel->create($dto->toArray())->load(self::RELATIONS);
    }

    public function getUserProgressDaily(int $user_id): \Illuminate\Support\Collection
    {
        return Activity::whereNotNull('user_progress_id')
            ->whereHas('user_progress', function ($query) use ($user_id) {
                $query->where('user_id', $user_id);
            })
            ->selectRaw('DATE(created_at) as day')
            ->distinct()
            ->pluck('day');
    }
}
