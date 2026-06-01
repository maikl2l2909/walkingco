import React, {useCallback, useState, useEffect} from 'react';
import {withRouter} from 'react-router-dom';
import AddOverview from './components/AddOverview';
import AddAddress from './components/AddAddress';
import AddNotes from './components/AddNotes';
import AddCompanyDetails from './components/AddCompanyDetails';
import {showMessage} from "../../utils";
import {
  Banner,
  Button,
  ButtonGroup,
  Layout,
  Spinner,
} from '@shopify/polaris';

const CreateCustomer = ({api}) => {
  const [customer, handleCustomerChange] = useState({
    first_name: '',
    last_name: '',
    birthday: null,
    email: '',
    phone: '',
    accepts_marketing: false,
    company: '',
    address_1: '',
    address_2: '',
    city: '',
    country: '',
    province: '',
    zip: '',
    notes: '',
    store_id: '',
    employee_id: '',
  });
  const [showErrorBanner, setErrorBanner] = useState(false);
  const [error, setErrors] = useState([]);
  const [shopIds, setShopIds] = useState([]);
  const [autocomplete, setAutocomplete] = useState(null);
  const [showLoader, setLoaderStatus] = useState(false);

  const onCustomerChange = useCallback((value, event) => {
    let field = null;
    if (event.type === 'click') {
      field = event.target.firstElementChild.name;
    } else if (typeof event === 'string') {
      field = event;
    } else {
      field = event.target.name;
    }
    handleCustomerChange(prevState => ({...prevState, [field]: value}));
  }, [customer]);

  const resetCustomer = () => handleCustomerChange({
    first_name: '',
    last_name: '',
    birthday: null,
    email: '',
    phone: '',
    accepts_marketing: false,
    company: '',
    address_1: '',
    address_2: '',
    city: '',
    country: '',
    province: '',
    zip: '',
    notes: '',
    store_id: '',
    employee_id: '',
  });

  const fetchShopIds = () => {
    api.get('/api/offline-stores', (err, res) => {
      if (!err) {
        let shopIdsOptions = [];
        res.forEach(store => {
          shopIdsOptions.push({
            label: `${store.name} - (${store.id})`,
            value: store.id.toString(),
          });
        });

        setShopIds(shopIdsOptions);
      } else {
        setErrors(err.error);
      }
    });
  };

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

      handleCustomerChange(prevState => ({
        ...prevState,
        ...customerAddress
      }));
    }
  };

  useEffect(() => {
    fetchShopIds();
    setAutocomplete(new google.maps.places.Autocomplete(document.getElementById('autocomplete'), {}));
  }, []);

  useEffect(() => {
    if (autocomplete) {
      autocomplete.addListener("place_changed", handlePlaceSelect);
    }
  }, [autocomplete]);

  const createCustomer = () => {
    setLoaderStatus(true);
    const data = {
      "first_name": customer.first_name,
      "last_name": customer.last_name,
      "birthday_date": customer.birthday,
      "email": customer.email,
      "phone": customer.phone,
      "accepts_marketing": customer.accepts_marketing,
      "addresses": [
        {
          "address_1": customer.address_1,
          "address_2": customer.address_2,
          "city": customer.city,
          "province": customer.province,
          "phone": customer.phone,
          "zip": customer.zip,
          "last_name": customer.first_name,
          "first_name": customer.last_name,
          "country": customer.country,
          "default": true
        }
      ],
      "notes": customer.notes,
      "company_details": {
        "store_id": customer.store_id,
        "employee_id": customer.employee_id
      }
    };

    api.post('/api/customers', data, (err, res) => {
      setLoaderStatus(false);
      if (err) {
        showMessage('Error', 'Customer was not created. Fix the next errors: ' + err.error, 'error', 25000);
      } else {
        showMessage('Success', 'Customer created', 'success', );
      }
      window.location.href = '/a/customers/'+res.id;//todo withRouter
    });
  };

  const loader = showLoader ? (<span className="custom-loader">
        <Spinner accessibilityLabel="Customer is saving" size="large" color="inkLightest" />
      </span>) : null;

  return (
    <div className="create-customer">
      {loader}
      <Layout>
        <Layout.AnnotatedSection>
          <div className="customer-create-btn-wrapper">
            <ButtonGroup>
              <Button onClick={resetCustomer}>Cancel</Button>
              <Button primary onClick={createCustomer}>Create</Button>
            </ButtonGroup>
          </div>
        </Layout.AnnotatedSection>
        { showErrorBanner ? (
          <Layout.AnnotatedSection title="Errors">
            <div className="customer-create-errors">
              <Banner
                onDismiss={() => setErrorBanner(false)}
                title="Customer was
                 not created"
                status="critical"
              >
                <p>{error}</p>
              </Banner>
            </div>
          </Layout.AnnotatedSection>
        ) : null}

        <Layout.AnnotatedSection title="Customer Overview">
          <AddOverview
            firstName={customer.first_name}
            lastName={customer.last_name}
            birthday={customer.birthday}
            email={customer.email}
            phone={customer.phone}
            marketing={customer.accepts_marketing}
            handleCustomerChange={onCustomerChange}
          />
        </Layout.AnnotatedSection>
        <Layout.AnnotatedSection title="Customer Address" description="Primary address">
          <AddAddress
            company={customer.company}
            street={customer.address_1}
            apartment={customer.address_2}
            city={customer.city}
            country={customer.country}
            state={customer.province}
            zip={customer.zip}
            handleAddressChange={onCustomerChange}
          />
        </Layout.AnnotatedSection>
        <Layout.AnnotatedSection title="Customer notes">
          <AddNotes
            notes={customer.notes}
            handleNotesChange={onCustomerChange}
          />
        </Layout.AnnotatedSection>
        <Layout.AnnotatedSection title="Company Details">
          <AddCompanyDetails
            storeId={customer.store_id}
            employeeId={customer.employee_id}
            shopIds={shopIds}
            handleCompanyChange={onCustomerChange}
          />
        </Layout.AnnotatedSection>

        { showErrorBanner ? (
          <Layout.AnnotatedSection title="Errors">
            <div className="customer-create-errors">
              <Banner
                onDismiss={() => setErrorBanner(false)}
                title="Customer is not created"
                status="critical"
              >
                <p>{error}</p>
              </Banner>
            </div>
          </Layout.AnnotatedSection>
        ) : null}

        <Layout.AnnotatedSection>
          <div className="customer-create-btn-wrapper">
            <ButtonGroup>
              <Button onClick={resetCustomer}>Cancel</Button>
              <Button primary onClick={createCustomer}>Create</Button>
            </ButtonGroup>
          </div>
        </Layout.AnnotatedSection>
      </Layout>
    </div>
  );
};

export default withRouter(CreateCustomer);