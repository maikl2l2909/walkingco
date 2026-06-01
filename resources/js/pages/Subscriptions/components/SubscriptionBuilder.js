import React from 'react';
import {
  Card, Select, TextField, TextStyle,
} from "@shopify/polaris";
import StoresList from "./StoresList";

function SubscriptionBuilder ({
                             api,
                             stores,
                             subscription,
                             onChange,
                             onChangeBoolean,
                             onSubscriptionStoreChange
                           }) {
  const recurringIntervals = [
    {label: 'Monthly', value: 'monthly'},
    {label: 'Quarterly', value: 'quarterly'},
    {label: 'Annually', value: 'annually'},
  ];

  const recurringTypes = [
    {label: 'Anniversary', value: 'anniversary'},
    {label: 'Fixed Renewal', value: 'fixed_renewal'}
  ];

  return (
    <div className="subscription-builder-wrapper">
      <Card>
        <div className="collection-builder">
          <div className="subscription-field">
            <StoresList
              storeId={+subscription.store_id}
              stores={stores}
              disabled={!!subscription.id}
              api={api}
              onStoreChange={onSubscriptionStoreChange}/>
          </div>
        </div>
      </Card>
      <Card>
        <div className="collection-builder">
          <TextStyle variation="strong">Subscription Details</TextStyle>
          <div className="subscription-field sub-inline">
            <div className="subscription-field-label">
              <TextStyle>Price:</TextStyle>
            </div>
            <div className="subscription-field-value">
              <TextField
                id="price"
                type="number"
                value={subscription.price}
                label=""
                onChange={(value) => onChange(value, 'price')}
              />
            </div>
          </div>
          <div className="subscription-field sub-inline">
            <div className="subscription-field-label">
              <TextStyle>Recurrence:</TextStyle>
            </div>
            <div className="subscription-field-value">
              <Select
                options={recurringIntervals}
                onChange={(value) => onChange(value, 'recurring_interval')}
                value={subscription.recurring_interval}
              />
            </div>
          </div>
          <div className="subscription-field sub-inline">
            <div className="subscription-field-label">
              <TextStyle>Recurrence Type:</TextStyle>
            </div>
            <div className="subscription-field-value">
              <Select
                options={recurringTypes}
                onChange={(value) => onChange(value, 'recurrence_type')}
                value={subscription.recurrence_type}
              />
            </div>
          </div>
          {subscription.recurrence_type === 'fixed_renewal' &&
            <div className="subscription-field sub-inline">
              <div className="subscription-field-label">
                <TextStyle>On:</TextStyle>
              </div>
              <div className="subscription-separated-value">
                <div className="value-part">
                  <TextField
                    id="fixed_date"
                    type="number"
                    value={subscription.fixed_date}
                    min="1"
                    max="31"
                    label=""
                    onChange={(value) => onChange(value, 'fixed_date')}
                  />
                </div>
                <div className="postfix-part">
                  <span>
                    of the month
                  </span>
                </div>
              </div>
            </div>
          }
        </div>
      </Card>
      <Card>
        <div className="collection-builder">
          <div className="subscription-field">
            <Select
              label={<TextStyle variation="strong">Active on Store Front</TextStyle>}
              options={
                [
                  {label: 'Yes', value: true},
                  {label: 'No', value: false}
                ]
              }
              onChange={(value) => onChangeBoolean(value, 'active')}
              value={subscription.active === 1 || subscription.active === true}
            />
          </div>
        </div>
      </Card>
      <Card>
        <div className="collection-builder">
          <div className="subscription-field">
            <Select
              options={
                [
                  {label: 'Curated Products', value: 'curated_products'},
                  {label: 'System Selection', value: 'system_selection'}
                ]
              }
              onChange={(value) => onChange(value, 'program_type')}
              value={subscription.program_type}
              label={<TextStyle variation="strong">Program Type</TextStyle>}
            />
          </div>
        </div>
      </Card>
   </div>
  );
}

SubscriptionBuilder.defaultProps = {
  subscription: {},
};

SubscriptionBuilder.propTypes = {

};

export default SubscriptionBuilder;
