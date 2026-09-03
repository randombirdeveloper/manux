<?php

declare(strict_types=1);

echo $mybbHeaderHtml ?? \App\Navigation\MybbHeaderBuilder::create($activeRoute ?? '')->render();
