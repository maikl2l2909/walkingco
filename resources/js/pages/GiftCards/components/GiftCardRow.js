import React from "react";
import {
  ResourceItem,
  TextStyle
} from "@shopify/polaris";

function GiftCardRow(giftCard) {
  const {id, customer_id, customer_firstname, customer_lastname, shopify_giftcard_id, customer_email, code, amount, created_at, last_updated_at} = giftCard;
  const shopUrl = 'https://thewalkingcompany.com/admin';

  return (
    <ResourceItem
      id={id}
      accessibilityLabel={`View details for ${customer_firstname} ${customer_lastname}`}
      persistActions
    >
      <div className="item__row">
        <div>
          <a href={`/a/customers/${customer_id}`} target="_blank"><TextStyle variation="strong">{customer_firstname} {customer_lastname}</TextStyle></a>
        </div>
        <div>
          <a href={`/a/customers/${customer_id}`}>{customer_email}</a>
        </div>
        <div>
          <a href={`${shopUrl}/gift_cards/${shopify_giftcard_id}`} target="_blank"><span>••••{ code.substr(4)}</span></a>
        </div>
        <div>
          <span>{ (+amount).toFixed(2) }</span>
        </div>
        <div>
          <span>{created_at}</span>
        </div>
        <div>
          <span>{last_updated_at}</span>
        </div>
      </div>
    </ResourceItem>
  );
}

export default GiftCardRow;