<?php

declare(strict_types=1);

return array (
  'api.v1.get.forum-design.catalog' => 
  array (
    'name' => 'api.v1.get.forum-design.catalog',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/forum-design/catalog',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\LiveDesignApiController',
      1 => 'catalog',
    ),
    'authenticated' => true,
    'permission' => 'theme.customize',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 400,
        1 => 401,
        2 => 403,
      ),
    ),
  ),
  'api.v1.get.forum-design.drafts' => 
  array (
    'name' => 'api.v1.get.forum-design.drafts',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/forum-design/drafts',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\LiveDesignApiController',
      1 => 'getDrafts',
    ),
    'authenticated' => true,
    'permission' => 'theme.customize',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 400,
        1 => 401,
        2 => 403,
      ),
    ),
  ),
  'api.v1.post.forum-design.drafts' => 
  array (
    'name' => 'api.v1.post.forum-design.drafts',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/forum-design/drafts',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\LiveDesignApiController',
      1 => 'createDraft',
    ),
    'authenticated' => true,
    'permission' => 'theme.customize',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 201,
      ),
      'errors' => 
      array (
        0 => 400,
        1 => 401,
        2 => 403,
      ),
    ),
  ),
  'api.v1.get.forum-design.drafts.show' => 
  array (
    'name' => 'api.v1.get.forum-design.drafts.show',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/forum-design/drafts/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\LiveDesignApiController',
      1 => 'showDraft',
    ),
    'authenticated' => true,
    'permission' => 'theme.customize',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 400,
        1 => 401,
        2 => 403,
        3 => 404,
      ),
    ),
  ),
  'api.v1.put.forum-design.drafts.update' => 
  array (
    'name' => 'api.v1.put.forum-design.drafts.update',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'PUT',
    ),
    'path' => '/api/v1/forum-design/drafts/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\LiveDesignApiController',
      1 => 'updateDraft',
    ),
    'authenticated' => true,
    'permission' => 'theme.customize',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 400,
        1 => 401,
        2 => 403,
        3 => 404,
        4 => 409,
      ),
    ),
  ),
  'api.v1.post.forum-design.drafts.preview' => 
  array (
    'name' => 'api.v1.post.forum-design.drafts.preview',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/forum-design/drafts/{id}/preview',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\LiveDesignApiController',
      1 => 'previewDraft',
    ),
    'authenticated' => true,
    'permission' => 'theme.customize',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 400,
        1 => 401,
        2 => 403,
        3 => 404,
      ),
    ),
  ),
  'api.v1.post.forum-design.drafts.publish' => 
  array (
    'name' => 'api.v1.post.forum-design.drafts.publish',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/forum-design/drafts/{id}/publish',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\LiveDesignApiController',
      1 => 'publishDraft',
    ),
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.publish',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 400,
        1 => 401,
        2 => 403,
        3 => 404,
        4 => 409,
      ),
    ),
  ),
  'api.v1.get.forum-design.releases' => 
  array (
    'name' => 'api.v1.get.forum-design.releases',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/forum-design/releases',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\LiveDesignApiController',
      1 => 'releases',
    ),
    'authenticated' => true,
    'permission' => 'theme.customize',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 400,
        1 => 401,
        2 => 403,
      ),
    ),
  ),
  'api.v1.post.forum-design.releases.restore-draft' => 
  array (
    'name' => 'api.v1.post.forum-design.releases.restore-draft',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/forum-design/releases/{id}/restore-draft',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\LiveDesignApiController',
      1 => 'restoreDraft',
    ),
    'authenticated' => true,
    'permission' => 'theme.customize',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 400,
        1 => 401,
        2 => 403,
        3 => 404,
      ),
    ),
  ),
);
