import React, {useCallback, useState, useMemo} from 'react';
import PropTypes from 'prop-types';
import {
  Banner,
  Card,
  Collapsible,
  ResourceItem,
  ResourceList,
  Scrollable,
  TextContainer,
  TextStyle
} from "@shopify/polaris";
import moment from 'moment';

const ContractList = ({contracts, email, handleModalChange}) => {
  const firstId = useMemo(() => {
    let value = null;
    for(var i = 0; i < contracts.length; i++) {
      if(contracts[i].status === 'active') {
        value = contracts[i].id;
        break;
      }
    }
    return value;
  }, [contracts]);
  const [openedRowId, setRowId] = useState(firstId);

  const handleToggle = useCallback((id) => {
    if (openedRowId) {
      document.getElementById(openedRowId).style.borderLeft = 'none';
    }
    document.getElementById(id).style.borderLeft = '4px solid #006fbb';
    setRowId(id);
  }, []);

  const renderItem = (item) => {
    const {
      id,
      shopify_contract_id,
      price,
      user_selection,
      zip,
      address_1,
      city,
      country,
      state,
      status,
      subscription,
      footbed_type,
      created_at,
      last_billed_at,
      next_bill_at,
      last_failed_at
    } = item;

    const successful_billing_attempts = item.billing_attempts.filter((item) => {
      return item.status === 'success';
    });

    return (
      <ResourceItem
        id={id}
        url=""
        accessibilityLabel={`View details for ${shopify_contract_id}`}
      >
        <div className="order-wrapper">
          <div onClick={() => handleToggle(id)}
               aria-expanded={openedRowId === id}
               aria-controls={`basic-collapsible-${id}`}
               className='order-row'
          >
            <div className="order-name">{subscription.domain}</div>
            <div className="order-source">{subscription.title}</div>
            <div>{moment(created_at).format('MM/DD/YY')}</div>
            <div>{last_billed_at ? moment(last_billed_at).format('MM/DD/YY') : 'N/A'}</div>
            <div>{status === 'active' ? moment(next_bill_at).format('MM/DD/YY') : 'N/A'}</div>
            <div>{last_failed_at ? moment(last_failed_at).format('MM/DD/YY') : 'N/A'}</div>
          </div>
          <Collapsible open={openedRowId === id} id={`basic-collapsible-${id}`}>
            <div><TextStyle variation="strong">{name}</TextStyle></div>
            <div style={{marginTop: '30px'}}>
              <TextContainer>
                <div className="contract-header-line">
                  <div className="contract-header">
                    #{id} Program: {subscription.domain} : {subscription.title}
                  </div>
                  <div className="contract-actions">
                    <span onClick={() => handleModalChange('edit', id)}>Edit</span>
                    <span onClick={() => handleModalChange('send now', id)}>Send Now</span>
                    <span onClick={() => handleModalChange('pause', id)}>Pause</span>
                    <span onClick={() => handleModalChange('cancel', id)}>Cancel</span>
                  </div>
                </div>
                <div className="contract-content">
                  <div className="contract-first-col">
                    <p><span>Status:</span><span><b>{status}</b></span></p>
                    <p><span>Price:</span><span>{price}</span></p>
                    <p><span>Ship To:</span><span>{zip} {address_1} {city}, {country} {state}</span></p>
                    <p><span>Size Selection:</span><span>{user_selection.size || ''}</span></p>
                    <p><span>Width Selection:</span><span>{user_selection.width || ''}</span></p>
                    <p><span>Footbed Type:</span><span>{footbed_type}</span></p>
                    <p><span>Join Date:</span><span>{created_at}</span></p>
                    <p><span>Last Charge Date:</span><span>{last_billed_at || 'N/A'}</span></p>
                    <p><span>Next Charge Date:</span><span>{status === 'active' ? next_bill_at : 'N/A'}</span></p>
                  </div>
                  <div className="contract-second-col">
                    <table>
                      <thead>
                        <tr>
                          <th>Order Number</th>
                          <th>Order Date</th>
                          <th>Item Name</th>
                        </tr>
                      </thead>
                      <tbody>
                      {successful_billing_attempts &&
                      successful_billing_attempts.map((attempt) => {
                        return <tr>
                          <td><a href={`https://${subscription.domain}/admin/orders/${attempt.shopify_order_id}`} target="_blank">{attempt.order_number}</a></td>
                          <td>{attempt.created_at}</td>
                          <td>{attempt.item &&
                          <>
                            <p>{attempt.item.name}</p>
                            <p>{attempt.item.size} / {attempt.item.color}</p>
                            <p>SKU: {attempt.item.sku}</p>
                          </>
                          }
                          </td>
                        </tr>
                      })
                      }
                      </tbody>
                    </table>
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
      resourceName={{singular: 'contract', plural: 'contracts'}}
      items={contracts}
      renderItem={renderItem}
    />
  );

  return (
    <div className="contract-list-wrapper">
      <Card>
        <Scrollable shadow horizontal={true}>
          <div style={{minWidth: '600px'}}>
            <div className="contract-list-headers">
              <div>Membership Site</div>
              <div>Subscription Program</div>
              <div>Join Date</div>
              <div>Last Charge Date</div>
              <div>Next Charge Date</div>
              <div>Cancel Date</div>
            </div>
            {contracts.length ? resourceList : <div className="empty-history"><Banner
              title={`Customer has no active contracts`}
              status="info"
            /></div>}
          </div>
        </Scrollable>
      </Card>
    </div>
  );
};

ContractList.propTypes = {
  contracts: PropTypes.array.isRequired,
};
ContractList.defaultProps = {
  contracts: [],
};

export default ContractList;