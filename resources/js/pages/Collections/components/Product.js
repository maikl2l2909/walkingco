import React, {useEffect, useState} from 'react';
import PropTypes from 'prop-types';
import {TextStyle} from "@shopify/polaris";
import {createObserver, onImageInView} from "../../../utils";
import LazyImage from "../../../helpers/LazyImage";

const Product = ({product}) => {
  const [imageObserver, setImageObserver] = useState(null);

  useEffect(() => {
    const imageObserver = createObserver(onImageInView);
    setImageObserver(imageObserver);

    return () => {
      imageObserver.disconnect();
    }
  }, []);

  const salePrice = product.data.originalPrice !== product.data.currentPrice ? (
    <TextStyle variation="negative"> | Sale Price: ${product.data.currentPrice}</TextStyle>
  ) : null;
  const productInfo = product.hasOwnProperty('data') ? (<React.Fragment>
      <p>Reg. Price: ${product.data.originalPrice} {salePrice}</p>
    {typeof product.data.isr !== 'undefined' && <p>ISR: {(product.data.isr * 100).toFixed(2)}%</p>}
    </React.Fragment>) : null;

  return (
    <div className="product-card">
      <div className="product-img-wrapper">
        <div className="draggable-block"/>
        {typeof product.data.isr !== 'undefined' ?
          <LazyImage
            observer={imageObserver}
            src={product.image}
            alt={product.name}
            isThumbnail={false}
          /> :
          <span className="subscription-image-box">
            <img src={product.image ? product.image : "/images/no-img2.png"} alt={product.name} />
          </span>
        }
        {/*<img src={product.image} alt={product.name} />*/}
      </div>
      <div className="product-info-wrapper">
        <a target="_blank" href={`/a/products/${product.product_id}/edit`}>
          <h4>{product.name}</h4>
          {productInfo}
        </a>
      </div>
    </div>
  );
};

Product.defaultProps = {
  product: {},
};

Product.propTypes = {
  product: PropTypes.object.isRequired,
};

export default Product;