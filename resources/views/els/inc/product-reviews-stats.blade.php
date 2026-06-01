<div class="product-reviews-stats">
    <div><span class="avg-rating"><span class="Polaris-Icon"><svg viewBox="0 0 20 20" class="Polaris-Icon__Svg" focusable="false" aria-hidden="true">
            <path d="M5.2 18a.8.8 0 0 1-.47-.152.8.8 0 0 1-.322-.762l.743-5.203-2.917-2.917a.8.8 0 0 1-.196-.81.798.798 0 0 1 .63-.544l4.398-.734 2.218-4.435a.808.808 0 0 1 .72-.443.8.8 0 0 1 .715.45l2.123 4.362 4.498.801a.8.8 0 0 1 .623.547.798.798 0 0 1-.198.806l-2.917 2.917.744 5.203a.8.8 0 0 1-.327.764.799.799 0 0 1-.827.064l-4.382-2.22-4.502 2.223A.792.792 0 0 1 5.2 18z"></path></svg>
            </span><span style="margin-left: 10px;" class="review-stats-info">{{ $stats->avg_rating }}</span></span>
            <span><a href="/a/reviews/products/{{ $product_id }}">Average Rating</a> <i class="fa fa-external-link" aria-hidden="true"></i></span>
    </div>
    <div class="review-stats-element">
        <span class="review-stats-info" >{{ $stats->published }}</span><span>published</span>
    </div>
    <div class="review-stats-element">
        <span class="review-stats-info" >{{ $stats->unpublished }}</span><span>unpublished</span>
    </div>
    <div class="review-stats-element">
        <span class="review-stats-info" >{{ $stats->spam }}</span><span>spam</span>
    </div>
    <div class="review-stats-element">
        <span class="review-stats-info" >{{ $stats->flagged }}</span><span>flagged</span>
    </div>
</div>