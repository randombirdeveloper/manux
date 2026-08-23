<?php

declare(strict_types=1);

return [
    'framework_active' => 'Enterprise Forum Framework Active',
    'welcome' => 'Welcome to :app_name',
    'error' => [
        'not_found' => 'Resource not found',
        'unauthorized' => 'Unauthorized access',
        'csrf_token_mismatch' => 'CSRF token verification failed.',
        'too_many_requests' => 'Too many requests. Please try again later.',
        'validation_failed' => 'The provided data failed validation.',
        'job_failed' => 'Background job execution failed.',
        'forbidden' => 'You do not have permission to perform this action.',
        'internal_server_error' => 'An internal server error occurred.',
    ],
    'validation' => [
        'required' => 'The :attribute field is required.',
        'email' => 'The :attribute field must be a valid email address.',
        'min' => 'The :attribute field must be at least :min characters.',
        'max' => 'The :attribute field may not be greater than :max characters.',
        'unique' => 'The :attribute has already been taken.',
    ],
    'queue' => [
        'job_queued' => 'Job successfully queued.',
        'job_processed' => 'Job processed successfully.',
    ],
    'notifications' => [
        'thread_created' => 'New thread created: :title',
        'post_replied' => ':user replied to your thread',
    ],
];
