<?php

declare(strict_types=1);
$sidebarBuilder = \App\Navigation\SidebarBuilder::create($activeRoute ?? '');
echo $sidebarBuilder->render();
