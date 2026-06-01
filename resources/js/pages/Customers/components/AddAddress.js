import React from 'react';
import PropTypes from 'prop-types';
import {
  Card,
  FormLayout,
  TextField,
  Select,
} from '@shopify/polaris';
import Countries from '../../../countries';

const AddAddress = ({
                      company,
                      street,
                      apartment,
                      city,
                      country,
                      state,
                      zip,
                      handleAddressChange,
                    }) => {

  const getCountryOptions = () => {
    const countryOptions = [{
       label: 'Select One',
        value: '',
        disabled: true
    }];
    for (let [countryName, countryObject] of Object.entries(Countries)) {
      countryOptions.push({
        label: countryName,
        value: countryObject.code,
      });
    }

    return countryOptions;
  };

  const getStateOptions = () => {
    let selectedCountry = null;
    for (let [countryName, countryObject] of Object.entries(Countries)) {
      if (countryObject.code === country) {
        selectedCountry = countryObject;
        break;
      }
    }

    let stateOptions = [{
      label: 'Select One',
      value: '',
      disabled: true
    }];
    if (selectedCountry) {
      for (let [province, code] of Object.entries(selectedCountry.province_codes)) {
        stateOptions.push({
          label: province,
          value: code,
        });
      }
    }

    return stateOptions;
  };

  return (
    <Card sectioned>
      <FormLayout>
        <TextField
          type="text"
          name="company"
          label="Company"
          value={company}
          onChange={(value) => handleAddressChange(value, event)}
        />
        <TextField
          id="autocomplete"
          type="text"
          name="address_1"
          label="Street Address"
          value={street}
          onChange={(value) => handleAddressChange(value, event)}
        />
        <TextField
          type="text"
          label="Apartment, Suite, etc."
          name="address_2"
          value={apartment}
          onChange={(value) => handleAddressChange(value, event)}
        />
        <TextField
          type="text"
          label="City / Province"
          value={city}
          name="city"
          onChange={(value) => handleAddressChange(value, event)}
        />
        <FormLayout.Group>
          <Select
            label="Country / Region"
            options={getCountryOptions()}
            value={country}
            name="country"
            onChange={(value) => handleAddressChange(value, event)}
          />
          <Select
            label="State"
            options={getStateOptions()}
            value={state}
            name="province"
            onChange={(value) => handleAddressChange(value, event)}
          />
          <TextField
            type="text"
            label="Zip / Postal Code"
            value={zip}
            name="zip"
            onChange={(value) => handleAddressChange(value, event)}
          />
        </FormLayout.Group>
      </FormLayout>
    </Card>
  );
};

AddAddress.propTypes = {
  company: PropTypes.string,
  street: PropTypes.string,
  apartment: PropTypes.string,
  city: PropTypes.string,
  country: PropTypes.string,
  state: PropTypes.string,
  zip: PropTypes.string,
  handleAddressChange: PropTypes.func.isRequired,
};

export default AddAddress;