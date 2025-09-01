<?php 

// Review Service
namespace App\Services;

use App\Models\Booking;
use App\Models\Review;
use App\Models\User;

class ReviewService
{
    /**
     * Create review and update cook ratings
     */
    public function createReview(Booking $booking, User $reviewer, array $reviewData): Review
    {
        // Determine who is being reviewed
        $revieweeId = $reviewer->id === $booking->customer_id 
            ? $booking->cook->user_id 
            : $booking->customer_id;

        $reviewerType = $reviewer->id === $booking->customer_id ? 'client' : 'cook';

        // Create review
        $review = Review::create([
            'booking_id' => $booking->id,
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $revieweeId,
            'reviewer_type' => $reviewerType,
            'rating' => $reviewData['rating'],
            'comment' => $reviewData['comment'] ?? null,
            'criteria_ratings' => $reviewData['criteria_ratings'] ?? null,
            'is_visible' => true,
            'is_verified' => $booking->status === 'completed'
        ]);

        // Update cook rating if reviewing a cook
        if ($reviewerType === 'client') {
            $booking->cook->updateRating();
        }

        return $review;
    }

    /**
     * Get review statistics for a user
     */
    public function getReviewStats(User $user): array
    {
        $reviews = $user->receivedReviews()->visible();

        return [
            'total_reviews' => $reviews->count(),
            'average_rating' => round($reviews->avg('rating'), 2),
            'rating_distribution' => [
                5 => $reviews->where('rating', 5)->count(),
                4 => $reviews->where('rating', 4)->count(),
                3 => $reviews->where('rating', 3)->count(),
                2 => $reviews->where('rating', 2)->count(),
                1 => $reviews->where('rating', 1)->count(),
            ],
            'recent_reviews' => $reviews->latest()->limit(10)->get()
        ];
    }
}
