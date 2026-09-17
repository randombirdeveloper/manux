<?php

declare(strict_types=1);

return array_merge(
    \App\Core\FileLoader::load('metadata.identity_access.auth'),
    \App\Core\FileLoader::load('metadata.identity_access.user'),
    \App\Core\FileLoader::load('metadata.identity_access.user_session'),
    \App\Core\FileLoader::load('metadata.identity_access.social'),
    \App\Core\FileLoader::load('metadata.identity_access.email_change')
);
