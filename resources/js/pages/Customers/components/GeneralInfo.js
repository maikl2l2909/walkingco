import React from 'react';
import PropTypes from 'prop-types';
import {Card, TextField, TextStyle} from "@shopify/polaris";
import moment from 'moment';

const GeneralInfo = ({customer, handleNotesChange}) => {
  const link = customer.shopify_id ? <a href={"https://thewalkingcompany.com/admin/customers/" + customer.shopify_id} target="_blank">view shopify profile</a> : null;
  const name = customer.first_name ? <span>{customer.first_name} {customer.last_name}</span> : null;
  const title = <span style={{display: 'flex', justifyContent: 'space-between'}}>{name} {link}</span>;
  const lastOrderTime = customer.orders && customer.orders.length ?
      moment(customer.orders[0]['created_at']).fromNow() : null;
  const birthday = customer.birthday ? (<TextStyle variation="subdued">
    Birthday Date: {moment(customer.birthday).format('MM/DD/Y')}
  </TextStyle>) : null;
  return (
    <Card title={title} sectioned>
      <div className="customer-location">
        {customer.addresses && customer.addresses.length ?
          <span>
            <TextStyle variation="subdued">{customer.addresses[0].city}</TextStyle>,
            <TextStyle variation="subdued">{' ' + customer.addresses[0].province}</TextStyle>,
            <TextStyle variation="subdued">{' ' + customer.addresses[0].country }</TextStyle>
          </span>
          : null}
        { birthday }
        <TextStyle variation="subdued">Join Date: {moment(customer.created_at).format('MM/DD/YY [at] hh:mm:ss a')}</TextStyle>
        <TextStyle variation="subdued">Customer for about {customer.human_time_diff || '...'}</TextStyle>
        <TextStyle variation="subdued">Level: <strong>{customer.level}</strong></TextStyle>
      </div>
      <div className="customer-notes">
        <TextField
          label="Notes"
          name="notes"
          value={customer.notes}
          multiline={2}
          onChange={(value) => handleNotesChange(value, event)}
        />
      </div>
      <div className="orders-info">
        <div className="last-order">
          <span>Last Order</span>
          <TextStyle variation="strong">{lastOrderTime}</TextStyle>
          <TextStyle variation="subdued">from Online store</TextStyle>
        </div>
        <div>
          <TextStyle variation="subdued">Total spent to date</TextStyle>
          {customer.total_spent ? <React.Fragment>
            <TextStyle variation="strong">${customer.total_spent}</TextStyle>
            <TextStyle variation="subdued">
              {customer.orders_number === 1 ? `1 order` : `${customer.orders_number} orders`}
            </TextStyle>
          </React.Fragment> : null}
        </div>
        <div>
          <TextStyle variation="subdued">Average order value</TextStyle>
          {parseInt(customer.total_spent) && parseInt(customer.orders_number) !== 0
            ? <TextStyle variation="strong">${(parseFloat(customer.total_spent) / parseInt(customer.orders_number)).toFixed(2)}</TextStyle>
            : <TextStyle variation="strong">$0.00</TextStyle>}
        </div>
      </div>
    </Card>
  );
};

GeneralInfo.propTypes = {
  customer: PropTypes.object.isRequired,
  handleNotesChange: PropTypes.func.isRequired,
};

export default GeneralInfo;

