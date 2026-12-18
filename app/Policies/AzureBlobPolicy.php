<?php

namespace App\Policies;

use App\Enums\AzureBlobOriginRequest;
use App\Models\User;

class AzureBlobPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function uploadToAzure(User $user, int $origin_id, AzureBlobOriginRequest $origin): bool
    {
        $originData = $origin->getModelFromOrigin()::find($origin_id);

        if (!$originData){
            return true;
        }

        if ($origin === AzureBlobOriginRequest::LESSON_ATTACHMENTS && !$originData->lesson){
            return false;
        }

        return match ($origin){
            AzureBlobOriginRequest::NEWSLETTER => (new NewsletterPolicy())->update($user, $originData),
            AzureBlobOriginRequest::ENTITY => (new EntityPolicy())->update($user),
            AzureBlobOriginRequest::TENANT => (new TenantPolicy())->update($user),
            AzureBlobOriginRequest::LESSON => (new LessonPolicy)->update($user, $originData),
            AzureBlobOriginRequest::LESSON_ATTACHMENTS => (new LessonPolicy)->update($user, $originData->lesson),
            AzureBlobOriginRequest::COURSE => (new CoursePolicy())->update($user, $originData),
        };

    }

    public function read(User $user, int $origin_id, AzureBlobOriginRequest $origin): bool
    {
        $originData = $origin->getModelFromOrigin()::find($origin_id);

        if (!$originData || !in_array($origin, [AzureBlobOriginRequest::LESSON, AzureBlobOriginRequest::LESSON_ATTACHMENTS])){
            return true;
        }

        if ($origin === AzureBlobOriginRequest::LESSON_ATTACHMENTS && !$originData->lesson){
            return false;
        }

        return match ($origin){
            AzureBlobOriginRequest::LESSON => (new LessonPolicy)->show($user, $originData),
            AzureBlobOriginRequest::LESSON_ATTACHMENTS => (new LessonPolicy)->show($user, $originData->lesson),
        };
    }
}
