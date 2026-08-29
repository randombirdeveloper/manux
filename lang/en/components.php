<?php

declare(strict_types=1);

return [
    'alert_default_message' => 'Alert message',
    'hero' => [
        'name' => 'Hero Banner',
        'title' => 'Welcome to ' . (defined('APP_NAME') ? APP_NAME : 'Manux'),
        'subtitle' => 'Modern, scalable, event-driven community platform',
        'cta_primary' => 'Explore Discussions',
        'cta_secondary' => 'Join Community',
    ],
    'card' => [
        'name' => 'Content Card',
        'title' => 'Card Title',
        'content' => 'Card description text goes here.',
    ],
    'navbar' => [
        'name' => 'Navigation Bar',
        'brand' => (defined('APP_NAME') ? APP_NAME : 'Manux'),
        'home' => 'Home',
        'threads' => 'Discussions',
        'categories' => 'Categories',
        'members' => 'Members',
        'login' => 'Sign In',
        'register' => 'Register',
    ],
    'footer' => [
        'name' => 'Footer',
        'copyright' => 'All rights reserved.',
        'about' => 'About Community',
        'privacy' => 'Privacy Policy',
        'terms' => 'Terms of Service',
    ],
    'sidebar' => [
        'name' => 'Sidebar',
    ],
    'seo' => [
        'name' => 'SEO Meta Injector',
        'meta_description' => (defined('APP_NAME') ? APP_NAME : 'Manux') . ' Platform',
    ],
    'form' => [
        'input_label' => 'Input Field',
        'submit_button' => 'Submit Form',
    ],
    'forum' => [
        'thread_list' => 'Discussion List',
        'thread_card' => 'Discussion Card',
        'post' => 'Forum Post',
        'categories' => 'Category List',
        'user_profile' => 'User Profile Card',
        'recent_activity' => 'Recent Activity',
        'online_users' => 'Online Members',
        'tag_cloud' => 'Popular Tags',
        'leaderboard' => 'Top Contributors',
        'poll' => 'Community Poll',
        'search_box' => 'Search Forum',
        'new_thread_form' => 'New Discussion Form',
        'no_threads' => 'No discussions found in this section.',
        'replies' => 'Replies',
        'views' => 'Views',
        'author' => 'Author',
        'created_at' => 'Created',
    ],
];
