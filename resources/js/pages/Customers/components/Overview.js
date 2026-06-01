import React from "react";
import PropTypes from 'prop-types';
import {Button, Card, Heading, TextStyle} from "@shopify/polaris";
import {isUserHasPermission, isUserHasRole} from "../../../utils";
import {PERMISSIONS, ROLES} from "../../../constants";

const Overview = ({customer, handlePopup}) => {
  const hideEditButton = () => {
    if (isUserHasRole(ROLES.admin)) {
      return false;
    }

    return isUserHasPermission(PERMISSIONS.rewardProgram) && !isUserHasPermission(PERMISSIONS.editCustomer);
  };

  const addresses = customer.addresses && customer.addresses.length ? (
    customer.addresses.map((address, index) => {
      return <React.Fragment key={index}>
        <div className="address-wrapper">
          <div className="address">
            <TextStyle variation="subdued">{address.address_1 ? address.address_1 : null}</TextStyle>
            <TextStyle variation="subdued">{address.address_1 && address.address_2 ? ', ' + address.address_2 : address.address_2}</TextStyle>
            <div>
              <TextStyle variation="subdued">{address.city}</TextStyle>,
              <TextStyle variation="subdued">{' ' + address.country}</TextStyle>
              <TextStyle variation="subdued">{' ' + address.zip}</TextStyle>
            </div>
          </div>
          { hideEditButton() ? null : (<div>
            <Button plain onClick={() => handlePopup('address', {position: index, id: address.address_id})}>Edit</Button>
          </div>)}
        </div>
      </React.Fragment>
    })
  ) : null;

  const companyDetails = customer.company_details ? (
    <div className="section-wrapper">
      <TextStyle variation="subdued">Customer added by</TextStyle>
      <div className="wrapper-2-col">
        <TextStyle variation="subdued">Employee ID</TextStyle>
        <TextStyle variation="strong">{customer.company_details.employee_id}</TextStyle>
      </div>
      <div className="wrapper-2-col">
        <TextStyle variation="subdued">Store ID</TextStyle>
        <TextStyle variation="strong">{customer.company_details.store_id}</TextStyle>
      </div>
    </div>
  ) : null;

  return (
    <Card sectioned>

      <Card.Section>
        <Heading>
          <div className="shipping-address-heading">
            Customer Overview { hideEditButton() ? null : (<Button plain onClick={() => handlePopup('overview')}>Edit</Button>) }
          </div>
        </Heading>
        <div className="section-wrapper">
          <a href={'mailto:' + customer.email} >{customer.email}</a>
          <TextStyle variation="subdued">{customer.phone || null}</TextStyle>
          { customer.accepts_marketing ? <TextStyle variation="subdued">
            Accepts marketing promotions
          </TextStyle> : null}
          { customer.state === 'enabled' ?  <TextStyle variation="subdued">Account invite sent</TextStyle> : null}
        </div>
      </Card.Section>

      <Card.Section>
        <Heading>
          <div className="shipping-address-heading">
            Addresses
          </div>
        </Heading>
        <div className="section-wrapper">
          {customer.first_name ?
            <TextStyle variation="subdued">{`${customer.first_name} ${customer.last_name}`}</TextStyle> : null}
           {addresses}
          { hideEditButton() ? null : <Button plain onClick={() => handlePopup('newAddress')}>Add new address</Button> }
        </div>
      </Card.Section>

      <Card.Section>
        <Heading>Company Details</Heading>
        {companyDetails}
      </Card.Section>

    </Card>
  );
};

Overview.propTypes = {
  customer: PropTypes.object.isRequired,
};

export default Overview;

