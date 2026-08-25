<?php
$sidebarBuilder = \App\Navigation\SidebarBuilder::create($activeRoute ?? '');
echo $sidebarBuilder->render();
