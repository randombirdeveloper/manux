<?php

declare(strict_types=1);

use App\View\Components\Forum\BreadcrumbComponent;

$component = new BreadcrumbComponent();
echo $component->render(['show_home' => true], get_defined_vars());
