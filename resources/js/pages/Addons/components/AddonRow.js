import React from "react";
import {
  Button,
  ResourceItem,
  TextStyle,
  Thumbnail,
} from "@shopify/polaris";

function AddonRow({addon, removeAddon}) {
  const {id, image, product_name, brand_name, clsvenstyclr, original_price} = addon;
  const media = <Thumbnail
    source={image}
    size="medium"
    alt="Product image"
  />;

  return (
    <ResourceItem
      id={id}
      url={false}
      media={media}
      accessibilityLabel={`View details for ${product_name}`}
    >
      <div className="item__row">
        <div><TextStyle variation="strong">{product_name}</TextStyle></div>
        <div>{brand_name}</div>
        <div>{clsvenstyclr}</div>
        <div>${original_price}</div>
        <div className="item-row__actions"><Button destructive plain onClick={() => removeAddon(id)}>Delete</Button>
        </div>
      </div>
    </ResourceItem>
  );
}

export default AddonRow;