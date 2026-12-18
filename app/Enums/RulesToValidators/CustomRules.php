<?php

namespace App\Enums\RulesToValidators;

enum CustomRules :string
{
    case GET_DEFAULT_TENANT = 'get_default_tenant';
    case GET_TENANT_BY_USER = 'get_tenant_by_user';
    case DELETE_TENANT = 'delete_tenant';
    case GET_USER_COURSES_TRAINING = 'get_user_courses_training';
    case GET_USER_COURSES = 'get_user_courses';
    case GET_MOST_ACQUIRED_COURSES = 'get_most_required_courses';
    case GET_PUBLIC_CERTIFICATE = 'get_public_certificate';
    case UPDATE_USER_COURSE_COMPLETED = 'update_user_course_complete';
    case UPDATE_TRAIL_COMPLETED = 'update_training_complete';
    case ADD_USER_ACHIEVEMENTS = 'add_user_achievements';
    case UPDATE_SEEN_AT = 'update_seen_at';
    case SEND_RESET_PASSWORD = 'send_reset_password';
    case RESET_PASSWORD = 'reset_password';
}
