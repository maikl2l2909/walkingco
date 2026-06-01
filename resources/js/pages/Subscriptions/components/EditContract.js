import React, {useEffect, useState, useCallback} from 'react';
import {Card, DatePicker, FormLayout, Select, TextField} from "@shopify/polaris";
import Countries from "../../../countries";
import moment from "moment";

const EditContract = ({api, address_1, city, country, state, zip, next_bill_at, user_selection, editingDataChange, subscription}) => {

  const [userSelectionOptions, setUserSelectionOptions] = useState({size: [], width: [], gender: [], footbed: []});
  const initDate = next_bill_at || '01-04-2021';
  const [{month, year}, setDate] = useState({month: (new Date(initDate)).getMonth(), year: (new Date(initDate)).getFullYear()});
  const [selectedDates, setSelectedDates] = useState({
    start: new Date(initDate),
    end: new Date(initDate)
  });

  useEffect(() => {
    api.post('/api/subscriptions/get-selection-options', {subscription} , (err, options) => {
      if (!err) {
        const defaultOption = {value: '', label: 'Choose here'};
        let sizeOptions = options.size.map((item) => {
          return {value: item, label: item};
        });
        sizeOptions.unshift(defaultOption);
        let widthOptions = options.width.map((item) => {
          return {value: item, label: item};
        });
        widthOptions.unshift(defaultOption);
        let genderOptions = options.gender.map((item) => {
          return {value: item, label: item};
        });
        genderOptions.unshift(defaultOption);
        let footbedOptions = options.footbed.map((item) => {
          return {value: item, label: item};
        });
        footbedOptions.unshift(defaultOption);
        setUserSelectionOptions({size: sizeOptions, width: widthOptions, gender: genderOptions, footbed: footbedOptions});
      }
    });
  }, []);

  useEffect(() => {
    editingDataChange(moment(selectedDates.start).format('YYYY-MM-DD'), 'next_bill_at');
  }, [selectedDates]);

  const getCountryOptions = () => {
    const countryOptions = [{
      label: 'Select One',
      value: '',
      disabled: true
    }];
    for (let [countryName, countryObject] of Object.entries(Countries)) {
      countryOptions.push({
        label: countryName,
        value: countryObject.code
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

  const handleMonthChange = useCallback(
    (month, year) => setDate({month, year}),
    [],
  );

  return (
    <Card sectioned>
      <FormLayout>
        <TextField
          id="autocomplete"
          type="text"
          name="address_1"
          label="Street Address"
          value={address_1}
          onChange={(value) => editingDataChange(value, 'address_1')}
        />
        <TextField
          type="text"
          label="City / Province"
          value={city}
          name="city"
          onChange={(value) => editingDataChange(value, 'city')}
        />
        <FormLayout.Group>
          <Select
            label="Country / Region"
            options={getCountryOptions()}
            value={country}
            name="country"
            onChange={(value) => editingDataChange(value, 'country')}
          />
          <Select
            label="State"
            options={getStateOptions()}
            value={state}
            name="state"
            onChange={(value) => editingDataChange(value, 'state')}
          />
          <TextField
            type="text"
            label="Zip / Postal Code"
            value={zip}
            name="zip"
            onChange={(value) => editingDataChange(value, 'zip')}
          />
        </FormLayout.Group>
        <p>User selection:</p>
        <FormLayout.Group>
            <Select
              label="Size"
              options={userSelectionOptions.size}
              value={user_selection.size}
              name="us_size"
              onChange={(value) => editingDataChange(value, 'us_size')}
            />
            <Select
              label="Width"
              options={userSelectionOptions.width}
              value={user_selection.width}
              name="us_width"
              onChange={(value) => editingDataChange(value, 'us_width')}
            />
          <Select
            label="Gender"
            options={userSelectionOptions.gender}
            value={user_selection.gender}
            name="us_gender"
            onChange={(value) => editingDataChange(value, 'us_gender')}
          />
          <Select
            label="Footbed type"
            options={userSelectionOptions.footbed}
            value={user_selection.footbed}
            name="us_footbed"
            onChange={(value) => editingDataChange(value, 'us_footbed')}
          />
        </FormLayout.Group>
        <p>Next billing at:</p>
        <FormLayout.Group>
          <DatePicker
            month={month}
            year={year}
            onChange={setSelectedDates}
            onMonthChange={handleMonthChange}
            selected={selectedDates}
          />
        </FormLayout.Group>
      </FormLayout>
    </Card>
  );
};

export default EditContract;