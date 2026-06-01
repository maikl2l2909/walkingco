<div class="container">
    <div>
        <h3>Hey {{ $review->author }}</h3>
    </div>

    <div style="font-size: 15px">
        <p>We've replied to your review left for <a href="https://{{ $reviewWithStoreProduct->myshopify_domain }}/products/{{ $reviewWithStoreProduct->shopify_handle }}">{{ $product->product_name }}</a>:</p>
        <p>Your review:<br>{{ $review->body }}</p>
        <p >Reply:<br>{{ $review->reply }}</p>
        <p>Feel free to reach us out if you have any questions or comments.</p>
        <p>Regards,<br>WalkingCo team.</p>
    </div>
</div>
