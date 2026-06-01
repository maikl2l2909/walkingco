import React, {useCallback, useState} from 'react';
import {withRouter} from 'react-router-dom';
import {
  Button,
  TextField
} from "@shopify/polaris";
import api from '../../components/Api';
import {showMessage} from "../../utils";

function CustomerRewardInfo({customer}) {
  if (!customer.hasOwnProperty('customer_member_level')) {
    if (customer.email || customer.email === null) {
      return null;
    } else {
      return (<div style={{marginTop: '2em'}}><p>Customer not found!</p></div>)
    }
  }

  return (
    <div className="table-wrapper">
      <table className="table-result">
        <thead>
        <tr>
          <th>Email</th>
          <th>Member Level</th>
          <th>Current Points</th>
          <th>Pending Points</th>
          <th>Redeemed Points</th>
        </tr>
        </thead>
        <tbody>
        <tr className="customer-row">
          <td>{customer.email}</td>
          <td>{customer.customer_member_level}</td>
          <td>{customer.current_points_avail}</td>
          <td>{customer.points_pending}</td>
          <td>{customer.total_points_redeemed}</td>
        </tr>
        </tbody>
      </table>
    </div>
  );
}

function CustomerMerging() {
  const [customers, setCustomer] = useState({
    old: {
      email: null,
    },
    new: {
      email: null,
    },
  });

  const handleTextFieldChange = useCallback(
    (value, id) => {
      if (value === '') {
        setCustomer(prevState => ({...prevState, [id]: {email: null}}));
      } else {
        setCustomer(prevState => ({...prevState, [id]: {email: value}}));
      }
    }, []
  );

  const handleClearButtonClick = useCallback(
    (id, event) => {
      setCustomer(prevState => {
        return {...prevState, [id]: {email: null}}
      });
    }, []
  );

  function searchCustomers() {
    const query = `?old=${customers.old.email}&new=${customers.new.email}`.toLowerCase();
    api.get(`/api/customers/merge/search${query}`, (err, res) => {
      if (!err) {
        return setCustomer(res);
      }

      showMessage('Error', err.message, 'error');
    });
  }

  function mergeCustomers() {
    api.post('/api/customers/merge', customers, (err, res) => {
      if (!err) {
        setCustomer(res);
        showMessage('Success', "Customers were merged successfully", 'success');
        return;
      }

      showMessage('Error', err.message, 'error');
    });
  }

  return (
    <div className="customers-merging">
      <div className="customer-wrapper">
        <div className="search-block">
          <div className="search-input">
            <TextField
              id="old"
              name="old"
              label="Old customer"
              value={customers.old.email}
              onChange={(value, id) => handleTextFieldChange(value, id)}
              clearButton
              onClearButtonClick={(id) => handleClearButtonClick(id, event)}
            />
            <CustomerRewardInfo customer={customers.old}/>
          </div>
          <div className="search-input">
            <TextField
              id="new"
              label="New customer"
              value={customers.new.email}
              onChange={(value, id) => handleTextFieldChange(value, id)}
              clearButton
              onClearButtonClick={(id) => handleClearButtonClick(id, event)}
            />
            <CustomerRewardInfo customer={customers.new}/>
          </div>
        </div>
        <div style={{marginTop: '1.9em'}}>
          <Button onClick={searchCustomers}>Search</Button>
        </div>
      </div>
      <div className="merge-actions">
        <Button primary onClick={mergeCustomers}>Merge customers</Button>
      </div>
    </div>
  );
}

export default withRouter(CustomerMerging);