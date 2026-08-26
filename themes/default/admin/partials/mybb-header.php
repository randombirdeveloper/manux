<?php
$mybbHeaderBuilder = \App\Navigation\MybbHeaderBuilder::create($activeRoute ?? '');
echo $mybbHeaderBuilder->render();
