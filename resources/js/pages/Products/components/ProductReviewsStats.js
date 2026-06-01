import React from 'react';
import {
  Card,
  Icon,
  SkeletonBodyText,
  Thumbnail
} from "@shopify/polaris";
import {
  StarFilledMinor
} from '@shopify/polaris-icons';

const ProductReviewsStats = ({stats}) => {
  return (
    <Card>
      {stats.image_1 ? (<div className="product-reviews-stats">
        <div>
          <Thumbnail
            source={stats.image_1}
            alt="Black choker necklace"
          />
          <span>{stats.product_name}</span>
        </div>
        <div className="stats-block">
          <span className="avg-rating">
            <Icon source={StarFilledMinor}/>{stats.avg_rating}
          </span>
          Average Rating
        </div>
        <div className="stats-block">
          <span>{stats.published}</span>
          <span>published</span>
        </div>
        <div className="stats-block">
          <span>{stats.unpublished}</span>
          <span>unpublished</span>
        </div>
        <div className="stats-block">
          <span>{stats.spam}</span>
          <span>spam</span>
        </div>
        <div className="stats-block">
          <span>{stats.flagged}</span>
          <span>flagged</span>
        </div>
      </div>) : <div style={{padding: '1em'}}><SkeletonBodyText lines={4}/></div>}
    </Card>
  );
};

export default ProductReviewsStats;