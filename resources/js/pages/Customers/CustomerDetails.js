import React, {useCallback, useEffect, useState} from 'react';
import {withRouter} from 'react-router-dom'
import Overview from './components/Overview';
import Details from './components/Details';
import AddAddress from "./components/AddAddress";
import AddOverview from "./components/AddOverview";
import EditCustomerInfo from "./components/EditCustomerInfo";
import {
  Button,
  Card,
  FormLayout,
  Heading,
  Icon, Pagination,
  Spinner,
  TextField,
} from "@shopify/polaris";
import {showMessage, showConfirm} from "../../utils";
import IssueCertificate from "./components/IssueCertificate";
import HandleCertificateStatus from "./components/HandleCertificateStatus";
import CertificateHistory from "./components/CertificateHistory";
import {CancelSmallMinor, StarFilledMinor} from "@shopify/polaris-icons";


const CustomerDetails = ({api, match}) => {
  const [customer, setCustomer] = useState({});
  const [reviews, setReviews] = useState([]);
  const [page, setPage] = useState(0);
  const [component, setComponent] = useState('');
  const [addressPosition, setAddressPosition] = useState(0);
  const [active, setActive] = useState(false);
  const [isNewAddressAdded, setNewAddressStatus] = useState(false);
  const [certificate, handleCertificate] = useState({amount: '20', updateRedeemed: true});
  const [certificateStatus, handleCertificateStatus] = useState({status: 'redeemed', note: null});
  const [newAddress, setNewAddress] = useState({
    company: '',
    address_1: '',
    address_2: '',
    city: '',
    country: '',
    province: '',
    zip: '',
  });
  const [availableRewardPoints, setAvailableRewardPoints] = useState(0);
  const [note, setRewardNote] = useState('');
  const [autocomplete, setAutocomplete] = useState(null);
  const [addressID, setCurrentAddressID] = useState(null);
  const [showLoader, setLoaderStatus] = useState(false);
  const pageSize = 5;
  let onSave = () => {};

  const handlePopup = useCallback((component, data) => {
    if (component === 'address') {
      setAddressPosition(data.position);
      setCurrentAddressID(data.id);
    } else if (component === 'handleCertificateStatus') {
      handleCertificateStatus(prevStatus => ({...prevStatus, id: data.id}));
    }

    setComponent(component);
    setActive(!active);
  }, [active]);

  const fetchCustomer = () => {
    api.get(`/api/customers/${match.params.id}`, (err, res) => {
      if (!err) {
        setReviews(res.reviews);
        setCustomer(res.customer);
      }
    });
  };
  
  const listReviews = reviews.slice(page, page + pageSize).map(function (review) {
    return <div style={{paddingLeft: '30px'}} key={review.id.toString()}>
      <hr/>
      <p style={{ marginBottom: "0" }}>
        <a target="_blank" href={`/a/reviews/${review.id}`}>{review.product.product_name} </a>
        <i className="fa fa-external-link" aria-hidden="true"></i>
      </p>
      <div className="avg-rating-block">
        <span><span style={{fontWeight: "100", fontSize: "20px", marginRight: "5px"}}>Rating:</span><Icon  source={StarFilledMinor}/> { (+review.rating).toFixed(2) }</span>
      </div>
      <p style={{fontSize: "0.8em"}}><span>Created at: </span><span>{review.created_at}</span></p>
    </div>
  });
  
  const handlePageChange = (pagination) => useCallback((value) => {
    if (pagination === 'next') {
      setPage(prevPage => prevPage + pageSize);
    }
    if (pagination === 'prev') {
      setPage(prevPage => prevPage - pageSize);
    }
  })

  const handlePlaceSelect = () => {
    let addressObject = autocomplete.getPlace();
    if (addressObject.hasOwnProperty('address_components')) {
      let customerAddress = {};
      addressObject.address_components.forEach(address => {
        if (address.types.indexOf('street_number') !== -1) {
          customerAddress.address_1 = address.long_name + ' ';
        } else if (address.types.indexOf('route') !== -1) {
          customerAddress.address_1 = customerAddress.address_1 ? customerAddress.address_1 + ' ' + address.long_name : address.long_name;
        } else if (address.types.indexOf('locality') !== -1) {
          customerAddress.city = address.long_name;
        } else if (address.types.indexOf('country') !== -1) {
          customerAddress.country = address.short_name;
        } else if (address.types.indexOf('administrative_area_level_1') !== -1) {
          customerAddress.province = address.short_name;
        } else if (address.types.indexOf('postal_code') !== -1) {
          customerAddress.zip = address.long_name;
        }
      });

      if (component === 'newAddress') {
        setNewAddress(prevState => ({
          ...prevState,
          ...customerAddress
        }));
      } else if (component === 'address') {
        setCustomer(prevState => {
          let addresses = prevState.addresses;
          if (addressID) {
            addresses = addresses.map((address) => {
              if (address.address_id === addressID) {
                return Object.assign(address, customerAddress);
              }
              return address;
            });

            return {...prevState, addresses: [...addresses]}
          }

          return {...prevState, addresses: [...prevState.addresses, ...customerAddress]};
        });
      }
    }
  };

  useEffect(() => {
    fetchCustomer();
  }, []);

  useEffect(() => {
    if (active && document.getElementById('autocomplete')) {
      setAutocomplete(new google.maps.places.Autocomplete(document.getElementById('autocomplete'), {}));
    }
  }, [customer, active]);

  useEffect(() => {
    if (autocomplete) {
      autocomplete.addListener("place_changed", handlePlaceSelect);
    }
  }, [autocomplete]);

  const updateCustomer = () => {
    let data = {};
    if (component === 'address') {
      data.addresses = customer.addresses;
      data.id = customer.id;
    } else if (component === 'overview') {
      data.first_name = customer.first_name;
      data.last_name = customer.last_name;
      data.birthday_date = customer.birthday;
      data.email = customer.email;
      data.phone = customer.phone;
      data.accepts_marketing = customer.accepts_marketing;
      data.id = customer.id;
    }
    setLoaderStatus(true);

    api.put(`/api/customers/${customer.id}`, data, (err, res) => {
      setLoaderStatus(false);
      if (err) {
        showMessage('Error', 'Customer was not updated. Fix the next errors: ' + err.error, 'error', 25000);
      } else {
        showMessage('Success', 'Customer updated', 'success', );
      }
    });
  };

  const onCustomerSave = () => {
    api.put(`/api/customers/${customer.id}`, customer, (err, res) => {
      if (err) {
        showMessage('Error', 'Customer was not updated. Fix the next errors: ' + err.error, 'error', 25000);
      } else {
        showMessage('Success', 'Customer updated', 'success', );
      }
    });
  };

  const onRewardCancel = (rewardId) => {
    showConfirm('Are you sure?', '', () => {
      api.delete(`/api/reward_certificates/${rewardId}/cancel`, (err, res) => {
        if (err) {
          showMessage('Error', 'Reward was not updated. Fix the next errors: ' + err.error, 'error', 25000);
        } else {
          showMessage('Success', 'Reward was deactivated', 'success');
        }
      });
    });
  };

  const addNewAddress = () => {
    setCustomer(prevState => ({...prevState, addresses: [...prevState.addresses, newAddress]}));
    setNewAddressStatus(true);
  };

  useEffect(() => {
    if (component === 'newAddress' && isNewAddressAdded) {
      const data = {
        id: customer.id,
        addresses: customer.addresses,
      };
      api.put(`/api/customers/${customer.id}`, data, (err, res) => {
        if (!err) {
          setNewAddressStatus(false);
          setNewAddress({
            company: '',
            address_1: '',
            address_2: '',
            city: '',
            country: '',
            province: '',
            zip: '',
          });
          showMessage('Success', 'Customer updated', 'success');
        } else {
          showMessage('Error', 'Customer was not updated. Fix the next errors: ' + err.error, 'error', 25000);
        }
      });
    }
  }, [customer, component, isNewAddressAdded]);

  const adjustRewardPoints = () => {
    const sign = component.indexOf('remove') !== -1 ? -1 : 1;
    const data = {
      'points_available': sign * Math.abs(availableRewardPoints),
      'note': note,
    };
    setActive(!active);
    setLoaderStatus(true);
    api.post(`/api/customers/${customer.id}/reward_points_adjust`, data, (err, res) => {
      setLoaderStatus(false);
      if (!err) {
        setCustomer(prevState => ({...prevState, reward_points: {
            points_available: parseFloat(prevState.reward_points.points_available) + parseFloat(data.points_available),
          }, reward_points_notes: [res.note, ...prevState.reward_points_notes],
        }));
        setAvailableRewardPoints(0);
        setRewardNote('');
        showMessage('Success', 'Customer updated', 'success');
      } else {
        showMessage('Error', 'Customer was not updated. Fix the next errors: ' + err.error, 'error', 25000);
      }
    });
  };

  const createCertificate = () => {
    setActive(!active);
    setLoaderStatus(true);
    api.post(`/api/reward_certificates`, {
      customer_id: customer.id,
      amount: +certificate.amount,
      updateRedeemed: certificate.updateRedeemed,
    }, (err, res) => {
      setLoaderStatus(false);
      if (!err) {
        showMessage('Success', 'Certificate created', 'success');
        setCustomer(prevState => ({
          ...prevState,
          certificates: [...prevState.certificates, res],
          rewards: [...prevState.rewards, res],
        }));
        handleCertificate({amount: '20', updateRedeemed: true});
      } else {
        showMessage('Error', 'Certificate was not created: ' + err.error, 'error', 25000);
      }
    });
  };

  const setCertificateStatus = () => {
    setActive(!active);
    setLoaderStatus(true);
    api.post(`/api/reward_certificates/${certificateStatus.id}/status`, {
      customer_id: customer.id,
      status: certificateStatus.status,
      note: certificateStatus.note,
    }, (err, res) => {
      setLoaderStatus(false);
      if (!err) {
        showMessage('Success', 'Certificate status updated', 'success');
        setCustomer({...customer, rewards: customer.rewards.map((item) => {
          if (item.id === res.certificate['id']) {
            return res.certificate;
          }

          return item;
          })});
        handleCertificateStatus({status: 'redeemed', note: null})
      } else {
        showMessage('Error', 'Certificate status was not updated: ' + err.error, 'error', 25000);
      }
    });
  };

  const onCustomerChange = (value, event) => {
    let field = null;
    if (event.type === 'click') {
      field = event.target.firstElementChild.name;
    } else if (typeof event === 'string') {
      field = event;
    } else {
      field = event.target.name;
    }

    if (component === 'address') {
      setCustomer(prevState => {
        const addresses = prevState.addresses;
        addresses[addressPosition][field] = value;
        return {...prevState, addresses: addresses};
      });
    } else {
      setCustomer(prevState => ({...prevState, [field]: value}));
    }
  };

  const handleAvailableRewardPoints = (value) => {
    setAvailableRewardPoints(value);
  };

  const handleNewAddress = (value, event) => {
    return setNewAddress(prevState => ({...prevState, [event.target.name]: value}));
  };

  const handleIssuedCertificate = (value, id) => {
    return handleCertificate(prevState => ({...prevState, [id]: value}));
  };

  const onCertificateStatusChange = (value, id) => {
    return handleCertificateStatus(prevStatus => ({...prevStatus, [id]: value}))
  };

  const editOverviewComponent = (
    <AddOverview
      firstName={customer.first_name}
      lastName={customer.last_name}
      birthday={customer.birthday}
      email={customer.email}
      phone={customer.phone}
      marketing={customer.accepts_marketing}
      handleCustomerChange={onCustomerChange}
    />
  );

  const newAddressComponent = (
    <AddAddress
      company={newAddress.company}
      street={newAddress.address_1}
      apartment={newAddress.address_2}
      city={newAddress.city}
      country={newAddress.country}
      state={newAddress.province}
      zip={newAddress.zip}
      handleAddressChange={handleNewAddress}
    />
  );

  const editAddressComponent = customer.addresses && customer.addresses.length > 0 && addressPosition >= 0 ? (
    <AddAddress
      company={customer.addresses[addressPosition].company}
      street={customer.addresses[addressPosition].address_1}
      apartment={customer.addresses[addressPosition].address_2}
      city={customer.addresses[addressPosition].city}
      country={customer.addresses[addressPosition].country}
      state={customer.addresses[addressPosition].province}
      zip={customer.addresses[addressPosition].zip}
      handleAddressChange={onCustomerChange}
    />
  ) : null;

  const rewardsAdjustmentComponent = (
    <FormLayout>
      <TextField
        value={availableRewardPoints}
        type="number"
        min={0}
        onChange={(value) => handleAvailableRewardPoints(value)}
        label="Adjust available reward points"
      />
      <TextField
        value={note}
        type="text"
        multiline={true}
        onChange={(value) => setRewardNote(value)}
        label="Note"
      />
    </FormLayout>
  );

  const issueCertificateComponent = (
    <IssueCertificate
      certificate={certificate}
      handleCertificate={handleIssuedCertificate}
    />
  );

  const handleCertificateStatusComponent = (
    <HandleCertificateStatus certificate={certificateStatus} handleCertificate={onCertificateStatusChange}/>
  );

  const getComponent = () => {
    if (component === 'address') {
      onSave = updateCustomer;
      return editAddressComponent;
    } else if (component === 'newAddress') {
      onSave = addNewAddress;
      return newAddressComponent;
    } else if (component === 'removeRewards' || component === 'addRewards') {
      onSave = adjustRewardPoints;
      return rewardsAdjustmentComponent;
    } else if (component === 'issueCertificate') {
      onSave = createCertificate;
      return issueCertificateComponent;
    } else if (component === 'handleCertificateStatus') {
      onSave = setCertificateStatus;
      return handleCertificateStatusComponent;
    }

    onSave = updateCustomer;
    return editOverviewComponent;
  };

  const loader = showLoader ? (<span className="custom-loader">
        <Spinner accessibilityLabel="Customer is saving" size="large" color="inkLightest" />
      </span>) : null;

  return (
    <div className='customer-details'>
      {loader}
      <div className="overview-block">
        <Overview
          customer={customer}
          handlePopup={handlePopup}
        />
        <Card>
          <div style={{margin: '20px 20px 0 30px'}}><Heading>Reviews:</Heading></div>
          {listReviews}
          <div className="pagination-wrapper pagination-margin">
            <Pagination
              hasPrevious={+page > 1}
              onPrevious={handlePageChange('prev')}
              hasNext={reviews.length > (page + pageSize)}
              onNext={handlePageChange('next')}
            />
          </div>
        </Card>
      </div>
      <div className="details-block">
        <Details
          handleCustomerChange={onCustomerChange}
          handlePopup={handlePopup}
          customer={customer}
          handleRewardCancel={onRewardCancel}
        />

        <div className="details-actions">
          <Button onClick={onCustomerSave}>Save</Button>
        </div>
      </div>


      <EditCustomerInfo
        active={active}
        component={getComponent()}
        onSave={onSave}
        handleChange={handlePopup}
      />
    </div>
  );
};

export default withRouter(CustomerDetails);