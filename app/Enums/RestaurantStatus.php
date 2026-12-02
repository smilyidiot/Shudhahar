<?php

namespace App\Enums;

enum RestaurantStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Verified = 'verified';
    case Rejected = 'rejected';
}
