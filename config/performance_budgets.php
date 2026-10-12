<?php

declare(strict_types=1);

return [
    'global' => [
        'mobile_first_load_max_kb' => 500,
        'mobile_lcp_p75_max_ms' => 2500,
        'first_page_css_transfer_max_kb' => 75,
        'core_js_transfer_max_kb' => 100,
        'rich_editor_initial_max_kb' => 0,
        'home_dom_elements_max' => 1200,
        'unanswered_topic_reduction_target_percent' => 20.0,
        'first_response_time_improvement_target_percent' => 25.0,
        'new_user_activation_target_percent' => 15.0,
        'ci_feedback_reduction_target_percent' => 40.0,
    ],
    'routes' => [
        'home' => [
            'max_css_kb' => 75,
            'max_js_kb' => 100,
            'max_dom_elements' => 1200,
            'p95_latency_ms' => 50,
        ],
        'thread_list' => [
            'max_css_kb' => 80,
            'max_js_kb' => 110,
            'max_dom_elements' => 1300,
            'p95_latency_ms' => 40,
        ],
        'thread_view' => [
            'max_css_kb' => 85,
            'max_js_kb' => 120,
            'max_dom_elements' => 1400,
            'p95_latency_ms' => 35,
        ],
        'thread_create' => [
            'max_css_kb' => 90,
            'max_js_kb' => 130,
            'max_dom_elements' => 1000,
            'p95_latency_ms' => 60,
        ],
        'profile' => [
            'max_css_kb' => 75,
            'max_js_kb' => 105,
            'max_dom_elements' => 1100,
            'p95_latency_ms' => 45,
        ],
        'search' => [
            'max_css_kb' => 75,
            'max_js_kb' => 100,
            'max_dom_elements' => 1200,
            'p95_latency_ms' => 80,
        ],
        'admin' => [
            'max_css_kb' => 150,
            'max_js_kb' => 200,
            'max_dom_elements' => 1800,
            'p95_latency_ms' => 120,
        ],
    ],
];
