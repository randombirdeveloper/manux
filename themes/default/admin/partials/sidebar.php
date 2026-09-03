<?php

declare(strict_types=1);

echo $sidebarHtml ?? \App\Navigation\SidebarBuilder::create($activeRoute ?? '')->render();
