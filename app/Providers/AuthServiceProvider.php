<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        \App\Models\Question::class => \App\Policies\QuestionPolicy::class,
        \App\Models\Answer::class => \App\Policies\AnswerPolicy::class,
        \App\Models\Comment::class => \App\Policies\CommentPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();
    }
}
