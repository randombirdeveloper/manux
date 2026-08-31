<?php

declare(strict_types=1);
$mybbHeaderBuilder = \App\Navigation\MybbHeaderBuilder::create($activeRoute ?? '');
echo $mybbHeaderBuilder->render();
