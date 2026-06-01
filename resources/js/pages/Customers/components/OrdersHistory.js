import React, {useCallback, useState} from 'react';
import PropTypes from 'prop-types';
import {
  Banner,
  Card,
  Collapsible,
  ResourceItem,
  ResourceList,
  TextContainer,
  TextStyle
} from "@shopify/polaris";
import moment from 'moment';

const OrdersHistory = ({orders}) => {
  const [openedRowId, setRowId] = useState(null);

  const handleToggle = useCallback((id) => {
    if (openedRowId) {
      document.getElementById(openedRowId).style.borderLeft = 'none';
    }
    document.getElementById(id).style.borderLeft = '4px solid #006fbb';
    setRowId(id);
  }, []);

  const makeLineItemBlock = (lineItems) => {
    if (!lineItems || lineItems.length === 0) {
      return;
    }

    return (
      <React.Fragment >
        {lineItems.map((item, index) => {
          const {
            title,
            product_title,
            image_src,
            price = 0,
            discount = 0,
            original_price = 0,
            quantity,
            sku,
            gtin,
            properties,
            brand_name
          } = item;

          const line_items = typeof properties === 'array' ? properties.map((prop, index) => (
            <div className="line-item-prop" key={index}>
              <TextStyle variation="subdued">{prop.name}</TextStyle>
              <TextStyle>{prop.value}</TextStyle>
            </div>
          )) : null;

          const sku_line = (<div className="line-item-data">
            <TextStyle variation="subdued">SKU</TextStyle>
            <TextStyle variation="strong">{sku}</TextStyle>
          </div>);

          const gtin_line = gtin ? (<div className="line-item-data">
            <TextStyle variation="subdued">GTIN</TextStyle>
            <TextStyle variation="strong">{gtin}</TextStyle>
          </div>) : null;

          const currentPrice = discount != 0 ? +price - (+discount / quantity) : +price;
          const oldPrice = +original_price !== +currentPrice ? (<span className="line-item-old-price">${(+original_price).toFixed(2)}</span>) : null;

          return (
            <div className="order-line-item" key={index}>
              <div className="line-item-img-wrapper">
                <img src={image_src} alt={product_title}/>
              </div>
              <div className="line-item-info">
                <TextStyle variation="subdued">{brand_name}</TextStyle>
                <h5>{product_title}</h5>
                <div className="line-item-price">
                  <TextStyle variation="subdued">{title}</TextStyle>
                  <span>
                    {oldPrice}
                     <TextStyle variation="subdued">${(+currentPrice).toFixed(2)} x {quantity} =</TextStyle> <TextStyle
                    variation="strong">${(quantity * currentPrice).toFixed(2)}</TextStyle>
                  </span>
                </div>
                {sku_line}
                {gtin_line}
                {line_items}
              </div>
            </div>
          );
        })}
      </React.Fragment>);
  };

  const makeShippingLines = (shipping_lines) => {
    if (!shipping_lines || shipping_lines.length === 0)
      return (<div className="shipping-line" >
        <TextStyle variation="subdued"/>
        <span>
          <TextStyle variation="strong">$0.00</TextStyle>
        </span>
    </div>);

    return shipping_lines.map((shipping, index) => (
      <div className="shipping-line" key={index}>
        <TextStyle variation="subdued">{shipping.name}</TextStyle>
        <span>
          {shipping.original_price !== shipping.price ?
            (<span className="text-crossed">${shipping.original_price.toFixed(2)}</span>) :
            (<span className="text-crossed">{shipping.original_price ? null : '$0.00'}</span>)}
            <TextStyle variation="strong"> ${shipping.price.toFixed(2)}</TextStyle>
        </span>
      </div>
    ))
  };

  const renderItem = (item) => {
    const {
      id,
      name,
      source,
      financial_status = 'Pending',
      fulfillment_status = 'Unfulfilled',
      credit_card_number,
      total_price = 0,
      total_tax = 0,
      line_items,
      created_at,
      shipping_lines,
    } = item;

    let subtotal = 0;
    line_items.forEach(item => {
      subtotal += item.quantity * item.price - item.discount;
    });

    return (
      <ResourceItem
        id={id}
        url=""
        accessibilityLabel={`View details for ${name}`}
      >
        <div className="order-wrapper">
          <div onClick={() => handleToggle(id)}
               aria-expanded={openedRowId === id}
               aria-controls={`basic-collapsible-${id}`}
               className='order-row'
          >
            <div className="order-name">Order #{name}</div>
            <div className="order-source">${(total_price).toFixed(2)} from {source}</div>
            <div className="order-date">{moment(created_at).format('MM/DD/YY [at] hh:mm:ss a')}</div>
          </div>
          <Collapsible open={openedRowId === id} id={`basic-collapsible-${id}`}>
            <div style={{marginTop: '30px'}}>
              <TextContainer>
                <div className="order-general-info">
                  <div className="order-info-row order-status">
                    <TextStyle variation="subdued">Status</TextStyle>
                    <span className="order-status-wrapper">
                      <span style={fulfillment_status.toLowerCase() === 'pending' ? {color:'red', borderColor: 'red'} : null}>{financial_status}</span>
                      <span style={fulfillment_status.toLowerCase() === 'unfulfilled' ? {color:'red', borderColor: 'red'} : null}>{fulfillment_status}</span>
                    </span>
                  </div>
                </div>
                <div className="order-line-items-wrapper">
                  {makeLineItemBlock(line_items)}
                </div>
                <div className="order-total-wrapper">
                  <div className="order-info-row order-subtotal">
                    <TextStyle variation="subdued">Subtotal</TextStyle>
                    <TextStyle variation="subdued">{line_items.length} items</TextStyle>
                    <TextStyle variation="strong">${subtotal.toFixed(2)}</TextStyle>
                  </div>
                  <div className="order-info-row order-shipping">
                    <TextStyle variation="subdued">Shipping</TextStyle>
                      { makeShippingLines(shipping_lines) }
                  </div>
                  <div className="order-info-row order-tax">
                    <TextStyle variation="subdued">Tax</TextStyle>
                    <TextStyle variation="strong">${(+total_tax).toFixed(2)}</TextStyle>
                  </div>
                  <div className="order-info-row order-total">
                    <TextStyle variation="strong">Total</TextStyle>
                    <TextStyle variation="strong">${(+total_price).toFixed(2)}</TextStyle>
                  </div>
                  <div className="order-info-row order-credit-card">
                    <TextStyle variation="subdued">Paid with {credit_card_number ? 'credit card' : null}</TextStyle>
                    <TextStyle variation="strong">{credit_card_number ? credit_card_number : (source === 'web' ? 'Paypal' : null)}</TextStyle>
                  </div>

                </div>
              </TextContainer>
            </div>
          </Collapsible>

        </div>
      </ResourceItem>
    );
  };

  const resourceList = (
    <ResourceList
      resourceName={{singular: 'order', plural: 'orders'}}
      items={orders}
      renderItem={renderItem}
    />
  );

  return (
    <Card title="Orders History">
      {orders.length ? resourceList : <div className="empty-history"><Banner
        title="Orders history is empty"
        status="info"
      /></div>}
    </Card>
  );
};

OrdersHistory.propTypes = {
  orders: PropTypes.array.isRequired,
};
OrdersHistory.defaultProps = {
  orders: [],
};

export default OrdersHistory;