import React from "react";
import {
  ResourceItem,
} from "@shopify/polaris";

function CustomerRow(customer) {
  let {id, first_name, last_name, email, phone} = customer;
  let url = `/a/customers/${id}`;

  if(customer.customer_first_name !== undefined) {
    first_name = customer.customer_first_name;
    last_name = customer.customer_last_name;
    email = customer.customer_email;
    url = `/a/contracts?q=${email}`;
  }

  return (
    <ResourceItem
      id={id}
      url={url}
      accessibilityLabel={`View details for ${first_name} ${last_name}`}
      persistActions
    >
      <div className="row-customer">
        <div className="customer-name">
          <a href="">{first_name} {last_name}</a>
        </div>
        <div className="customer-email">
          <a href="">{email}</a>
        </div>
        <div className="customer-phone">
          <a href="">{phone}</a>
        </div>
      </div>
    </ResourceItem>
  );
}

export default CustomerRow;