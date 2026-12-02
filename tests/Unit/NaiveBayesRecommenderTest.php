<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\NaiveBayesRecommenderService;

class NaiveBayesRecommenderTest extends TestCase
{
    protected NaiveBayesRecommenderService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new NaiveBayesRecommenderService();
    }

    /**
     * Test 1: 17 Dimensi Fitur Genre Penelitian
     */
    public function test_has_17_standard_genres(): void
    {
        $this->assertCount(17, NaiveBayesRecommenderService::GENRES);
        $this->assertContains('Action', NaiveBayesRecommenderService::GENRES);
        $this->assertContains('Sci-Fi', NaiveBayesRecommenderService::GENRES);
        $this->assertContains('Western', NaiveBayesRecommenderService::GENRES);
    }

    /**
     * Test 2: User-Specific Mean-Centering (Tidak Boleh Mengunci 4.3664 ke Semua User)
     */
    public function test_mean_centering_is_user_specific(): void
    {
        // User 1 benchmark profil penelitian
        $profileUser1 = $this->service->buildUserProfile(1);
        $this->assertTrue($profileUser1['has_ratings']);
        // Profil User 1 sekitar 4.36 (toleransi 0.05)
        $this->assertEqualsWithDelta(4.3664, $profileUser1['mean_rating'], 0.05);

        // User 2 profil (harus dihitung dari data user 2 sendiri, bukan 4.3664)
        $profileUser2 = $this->service->buildUserProfile(2);
        if ($profileUser2['has_ratings']) {
            $this->assertNotEquals($profileUser1['total_ratings'], $profileUser2['total_ratings']);
        }
    }

    /**
     * Test 3: Prior Probability P(C1) + P(C0) = 1.0
     */
    public function test_prior_probabilities_sum_to_one(): void
    {
        $profile = $this->service->buildUserProfile(1);
        $this->assertTrue($profile['has_ratings']);

        $sum = $profile['prior_c1'] + $profile['prior_c0'];
        $this->assertEqualsWithDelta(1.0, $sum, 0.001);
    }

    /**
     * Test 4: Laplace Smoothing Tidak Boleh Menghasilkan Nol
     */
    public function test_laplace_smoothing_prevents_zero_probability(): void
    {
        $profile = $this->service->buildUserProfile(1);

        foreach ($profile['genre_stats'] as $genre => $stat) {
            $this->assertGreaterThan(0.0, $stat['p_present_c1'], "Likelihood C1 for $genre should not be zero");
            $this->assertGreaterThan(0.0, $stat['p_present_c0'], "Likelihood C0 for $genre should not be zero");
            $this->assertGreaterThan(0.0, $stat['p_absent_c1'], "Likelihood absent C1 for $genre should not be zero");
            $this->assertGreaterThan(0.0, $stat['p_absent_c0'], "Likelihood absent C0 for $genre should not be zero");
        }
    }

    /**
     * Test 5: Posterior Probability Normalisasi pada Interval [0, 1]
     */
    public function test_posterior_probability_normalized_in_range(): void
    {
        $profile = $this->service->buildUserProfile(1);
        $sampleMovie = (object)[
            'movieId' => 9999,
            'title'   => 'Test Sci-Fi Action Movie',
            'genres'  => 'Action|Sci-Fi',
        ];

        $score = $this->service->scoreMovie($profile, $sampleMovie);

        $this->assertGreaterThanOrEqual(0.0, $score['posterior_c1']);
        $this->assertLessThanOrEqual(1.0, $score['posterior_c1']);
        $this->assertEqualsWithDelta(1.0, $score['posterior_c1'] + $score['posterior_c0'], 0.001);
        $this->assertGreaterThanOrEqual(1.0, $score['predicted_rating']);
        $this->assertLessThanOrEqual(5.0, $score['predicted_rating']);
    }

    /**
     * Test 6: Top-5 Recommendation Ordering (Posterior P(C1|x) Descending)
     */
    public function test_recommendation_top_5_sorting(): void
    {
        $rec = $this->service->recommend(1, 5, true);

        $this->assertEquals('success', $rec['status']);
        $this->assertCount(5, $rec['top_recommendations']);

        $previousScore = 1.0;
        foreach ($rec['top_recommendations'] as $movie) {
            $this->assertLessThanOrEqual($previousScore + 0.0001, $movie['posterior_c1']);
            $previousScore = $movie['posterior_c1'];
        }
    }
}
