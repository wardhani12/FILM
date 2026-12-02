<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('watchlists')) {
            Schema::create('watchlists', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedInteger('movie_id');
                $table->timestamps();

                $table->unique(['user_id', 'movie_id']);
                $table->index('user_id');
                $table->index('movie_id');
            });
        }

        if (!Schema::hasTable('recommendation_logs')) {
            Schema::create('recommendation_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedInteger('movie_id');
                $table->float('posterior_c1');
                $table->float('predicted_rating')->nullable();
                $table->json('genre_breakdown')->nullable();
                $table->string('model_version')->default('Bernoulli_NB_v1');
                $table->timestamps();

                $table->index(['user_id', 'created_at']);
            });
        }

        if (!Schema::hasTable('model_training_logs')) {
            Schema::create('model_training_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedInteger('total_ratings');
                $table->float('mean_rating');
                $table->unsignedInteger('c1_count');
                $table->unsignedInteger('c0_count');
                $table->float('prior_c1');
                $table->float('prior_c0');
                $table->float('execution_time_seconds')->default(0);
                $table->timestamps();

                $table->index('user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('model_training_logs');
        Schema::dropIfExists('recommendation_logs');
        Schema::dropIfExists('watchlists');
    }
};
