import React, {useCallback, useEffect, useMemo, useState} from 'react';
import {withRouter} from 'react-router-dom';
import {
  Card,
  Heading,
  Spinner,
  TextStyle,
  Modal
} from "@shopify/polaris";
import ContractList from "./components/ContractList";
import {showMessage} from "../../utils";
import EditContract from "./components/EditContract";

function ContractCustomer(props) {
  const [showLoader, setLoaderStatus] = useState(false);
  const [active, setStatus] = useState(false);
  const [currentModalData, setCurrentModalData] = useState({type: '', contractId: null});
  const [contracts, setContracts] = useState([]);
  const [queryEmail, setQueryEmail] = useState(props.location.search.replace('?q=', '').trim());
  const [editingData, setNewData] = useState({
    address_1: '',
    city: '',
    country: '',
    state: '',
    zip: '',
    user_selection: {},
    next_bill_at: ''
  });

  const getContracts = () => {
    setLoaderStatus(true);
    props.api.get('/api/contracts?q=' + queryEmail, (err, contracts) => {
      if (!err) {
        setContracts(contracts);
        setLoaderStatus(false);
      }
    });
  };

  const handleModalChange = (modalType = null, id = null) => {
    if(modalType === 'edit') {
      contracts.forEach((contract) => {
        if(contract.id === id) {
          setNewData({
            address_1: contract.address_1,
            city: contract.city,
            country: contract.country,
            state: contract.state,
            zip: contract.zip,
            user_selection: contract.user_selection,
            next_bill_at: contract.next_bill_at
          });
        }
      });
    }

    if(modalType) {
      setCurrentModalData({type: modalType, contractId: id});
    }
    setStatus(!active);
  };

  useEffect(() => {
    getContracts();
  }, []);

  const loader = showLoader ? (<span className="custom-loader">
        <Spinner size="large" color="inkLightest" />
      </span>) : null;

  const membershipSites = useMemo(() => {
    let domains = [];
    let contractsWithUniqueDomain = contracts.filter((contract) => {
      if (typeof contract.subscription.domain === 'string' && contract.subscription.domain && domains.indexOf(contract.subscription.domain) === -1) {
        domains.push(contract.subscription.domain);
        return true;
      }
      return false;
    });
    return contractsWithUniqueDomain.map((contract) => {
      return (
        <div>
          <a target="_blank" href={`https://${contract.subscription.domain}/admin/customers/${contract.shopify_customer_id}`}>
            {contract.subscription.domain}
          </a>
        </div>
      );
    });
  }, [contracts]);

  const expiredContracts = useMemo(() => {
    return contracts.filter((contract) => {
      return contract.status !== 'active';
    });
  }, [contracts]);

  const editingDataChange = (value, field) => {
    if(field.indexOf('us_') !== -1) {
      field = field.replace('us_', '');
      let userSelectionCopy = {...editingData.user_selection};
      userSelectionCopy[field] = value;
      setNewData(prevState => ({...prevState, user_selection: userSelectionCopy}));
    } else {
      setNewData(prevState => ({...prevState, [field]: value}));
    }
  };

  const modalTitle = useMemo(() => {
    switch (currentModalData.type) {
      case 'edit':
        return 'Edit Contract';
      case 'pause':
      case 'cancel':
        return 'Changing the contract status';
      case 'send now':
        return 'Send Now';
    }
  }, [currentModalData]);

  const modalText = useMemo(() => {
    switch (currentModalData.type) {
      case 'edit':
        return <EditContract
          subscription={contracts.length > 0 && contracts.filter((item) => {
            return item.id = currentModalData.contractId
          })[0].subscription}
          api={props.api}
          address_1={editingData.address_1}
          city={editingData.city}
          country={editingData.country}
          state={editingData.state}
          zip={editingData.zip}
          user_selection={editingData.user_selection}
          next_bill_at={editingData.next_bill_at}
          editingDataChange={editingDataChange}
        />;
      case 'pause':
        return 'Do you really want to change the contract status to "paused"?';
      case 'cancel':
        return 'Do you really want to change the contract status to "canceled"?';
      case 'send now':
        return 'Do you really want to send the product now?';
    }
  }, [currentModalData, editingData]);

  const onEditContract = () => {
    setLoaderStatus(true);
    props.api.post('/api/contracts/' + currentModalData.contractId, {data: editingData}, (err, editedContract) => {
      if (!err) {
        const updatedContracts = contracts.map((contract) => {
          if(contract.id === editedContract.id) {
            contract = editedContract;
          }
          return contract;
        });

        setContracts(updatedContracts);
        showMessage('Success', 'Contract successfully updated', 'success', 5000);
      }
      setLoaderStatus(false);
      setStatus(false);
    });
  };

  const onPauseContract = () => {
    setLoaderStatus(true);
    props.api.post('/api/contracts/' + currentModalData.contractId + '/pause', {}, (err, res) => {
      if (!err) {
        const updatedContracts = contracts.map((contract) => {
          if(contract.id === currentModalData.contractId) {
            contract.status = 'paused';
            contract.updated_at = res.updated_at;
          }
          return contract;
        });
        setContracts(updatedContracts);
        showMessage('Success', 'Product sent successfully', 'success', 25000);
      }
      setLoaderStatus(false);
      setStatus(false);
    });
  };

  const onCancelContract = () => {
    setLoaderStatus(true);
    props.api.post('/api/contracts/' + currentModalData.contractId + '/cancel', {}, (err, res) => {
      if (!err) {
        const updatedContracts = contracts.map((contract) => {
          if(contract.id === currentModalData.contractId) {
            contract.status = 'cancelled';
            contract.updated_at = res.updated_at;
          }
          return contract;
        });
        setContracts(updatedContracts);
        showMessage('Success', 'The contract status was successfully changed to "canceled"', 'success', 3500);
      } else {
        showMessage('Error', 'The contract status was not changed. Fix the next errors: ' + err.error, 'error', 5000);
      }
      setLoaderStatus(false);
      setStatus(false);
    });
  };

  const onSendNow = () => {
    setLoaderStatus(true);
    props.api.post('/api/contracts/' + currentModalData.contractId + '/charge', {}, (err, res) => {
      if (!err) {
        const updatedContracts = contracts.map((contract) => {
          if(contract.id === currentModalData.contractId) {
            contract.updated_at = res.updated_at;
          }
          return contract;
        });
        setContracts(updatedContracts);
        showMessage('Success', 'The contract\'s product was successfully sent', 'success', 3500);
      } else {
        showMessage('Error', 'The contract\'s product was not sent. Fix the next errors: ' + err.error, 'error', 5000);
      }
      setLoaderStatus(false);
      setStatus(false);
    });
  };

  const currentModalAction = useCallback(() => {
    switch (currentModalData.type) {
      case 'edit':
        return onEditContract();
      case 'pause':
        return onPauseContract();
      case 'cancel':
        return onCancelContract();
      case 'send now':
        return onSendNow();
    }
  }, [currentModalData, editingData]);

  return (
      <>
      <div className="back-to-link">
        <a href="/a/contract-customers"><i className="fa fa-angle-double-left"/>Back to customer's contracts</a>
      </div>
      <div className="customer-details" id="contracts-page">

        {contracts.length > 0 &&
          <>
            <div className="overview-block">
              {loader}
              <Card sectioned>
                <Card.Section>
                  <Heading>
                    <div className="shipping-address-heading">
                      Customer Overview
                    </div>
                  </Heading>
                  <div className="contracts-section">
                    <div><TextStyle
                      variation="subdued">{contracts[0].customer_first_name || null} {contracts[0].customer_last_name || null}</TextStyle>
                    </div>
                    <div><a href={'mailto:' + contracts[0].customer_email}>{contracts[0].customer_email}</a></div>
                    <div><TextStyle variation="subdued">{contracts[0].phone || null}</TextStyle></div>
                  </div>
                  <Heading>
                    <div className="shipping-address-heading">
                      Site Membership
                    </div>
                  </Heading>
                  <div className="contracts-section">
                    {membershipSites}
                  </div>
                </Card.Section>
              </Card>
            </div>
            <div className="details-block">
              <Card sectioned>
                <Card.Section>
                  <Heading>
                    <div className="shipping-address-heading">
                      Subscription Programs
                    </div>
                  </Heading>
                  <div className="active-contracts">
                    <ContractList contracts={contracts.filter((item) => {
                      return item.status === 'active';
                    })} email={queryEmail} handleModalChange={handleModalChange} />
                  </div>
                  {expiredContracts.length > 0 &&
                    <div className="inactive-contracts">
                      <Heading>
                        <div className="shipping-address-heading">
                          Expired Programs
                        </div>
                      </Heading>
                      <ContractList contracts={expiredContracts} email={queryEmail} handleModalChange={handleModalChange} />
                    </div>
                  }
                </Card.Section>
              </Card>
            </div>
            <Modal
              open={active}
              onClose={handleModalChange}
              title={modalTitle}
              primaryAction={{
                content: currentModalData.type !== 'edit' ? 'Yes' : 'Save',
                onAction: currentModalAction
              }}
              secondaryActions={[
                {
                  content: 'Cancel',
                  onAction: handleModalChange,
                }
              ]}
            >
              <Modal.Section>
                <div className="edit-customer-info">
                  {modalText}
                </div>
              </Modal.Section>
            </Modal>
          </>
        }
      </div>
      </>
  );
}

export default withRouter(ContractCustomer);