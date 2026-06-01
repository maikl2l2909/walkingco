import React from 'react';
import {Icon} from "@shopify/polaris";
import PropTypes from 'prop-types';
import {
  StarFilledMinor
} from '@shopify/polaris-icons';

const Rating = ({rating, scale = 5}) => {
  let stars = [...Array(scale).keys()].map(i => {
    let starClass = rating >= (i + 1) ? 'star-filled' : 'star-empty';

    return <span key={i} className={starClass}>
        <Icon source={StarFilledMinor} />
      </span>;
  });

  return (
    <div style={{display: 'inline-block'}}>
      <div className="rating-wrapper">
        {stars}
      </div>
    </div>
  );
};

Rating.propTypes = {
  rating: PropTypes.number,
};

export default Rating;