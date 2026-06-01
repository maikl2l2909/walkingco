import React from "react";
import {
  ResourceItem,
} from "@shopify/polaris";

function SubscriptionRow(subscription) {
  const {id, price, active, title, program_type, description} = subscription;

  return (
    <ResourceItem
      id={id}
      url={`/a/subscriptions/${id}`}
      accessibilityLabel={`View details for ${title}`}
      persistActions
    >
      <div className="row-customer">
        <div className="customer-name">
          <a href="">{title}</a>
        </div>
        <div className="customer-email">
          <a href="">{program_type && program_type[0].toUpperCase() + program_type.replace('_', ' ').substring(1)}</a>
        </div>
        <div className="customer-email">
          <a href="">${price.toFixed(2)}</a>
        </div>
        <div className="customer-email">
          <a href="">{active ? 'active' : 'inactive'}</a>
        </div>
      </div>
    </ResourceItem>
  );
}

export default SubscriptionRow;