<?php

declare(strict_types=1);

namespace App\Providers;

use App\Auth\Gate;
use App\Auth\Policies\ThreadPolicy;
use App\Auth\RbacEngine;
use App\Core\ServiceProvider;
use App\Database\EntityManager;
use App\Domain\Entities\Thread;

class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(RbacEngine::class, function () {
            $em = $this->container->get(EntityManager::class);
            return new RbacEngine($em);
        });

        $this->container->singleton(Gate::class, function () {
            Gate::definePolicy(Thread::class, new ThreadPolicy());
            return new Gate();
        });
    }
}

