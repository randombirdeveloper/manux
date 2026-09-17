<?php

declare(strict_types=1);

return [
    'heartbeat_failed' => 'Queue worker heartbeat could not be recorded.',
    'job_processed' => 'The queued job was processed.',
    'job_sent_to_dlq' => 'Job exceeded maximum attempts and was moved to dead letter queue.',
    'job_timed_out' => 'Job execution timed out after :seconds seconds.',
    'job_type_not_allowed' => 'The queued job type is not allowed.',
    'memory_limit_exceeded' => 'Queue worker stopped because the memory limit was reached.',
    'purge_failed' => 'Failed to purge failed queue jobs.',
    'record_failed' => 'Failed to record failed queue job.',
    'retry_failed' => 'Failed to retry queued job.',
    'worker_stopped_gracefully' => 'Queue worker stopped gracefully.',
];
