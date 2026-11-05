<?php

namespace WF\Onboard;

use Illuminate\Database\Eloquent\Builder;

/**
 * @method static \Illuminate\Database\Eloquent\Builder|static onboarded(bool $boarded = true)
 */
trait GetsOnboarded
{
    public function onboarding() : OnboardingManager
    {
        return app(OnboardingManager::class, ['user' => $this]);
    }

    public function scopeOnboarded(Builder $builder, bool $onboarded = true) : Builder
    {
        $clone = $onboarded ? null : clone $builder;

        // The raw steps, not `$this->onboarding()->steps()`: `$this` is the builder's empty model, and
        // resolving steps for it runs every attribute closure (a link needing a key throws) and caches
        // the resolved steps for the life of the process, one set per query.
        foreach (app(OnboardingSteps::class)->getRawSteps(static::class) as $step) {
            $step->applyScopes($builder);
        }

        if (! $onboarded) {
            return $clone->whereRaw(
                $builder->getQuery()->getGrammar()->reverseWheres($builder),
                $builder->getQuery()->getBindings()
            );
        }

        return $builder;
    }
}
