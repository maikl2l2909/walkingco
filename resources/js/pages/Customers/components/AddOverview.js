import React from 'react';
import PropTypes from 'prop-types';
import {
  Card,
  FormLayout,
  TextField,
  Checkbox,
} from '@shopify/polaris';
import BirthdayDate from "./BirthdayDate";

const AddOverview = ({
                       firstName,
                       lastName,
                       birthday,
                       email,
                       phone,
                       marketing,
                       handleCustomerChange,
                     }) => {

  return (
    <Card sectioned>
      <FormLayout>
        <FormLayout.Group>
          <TextField
            type="text"
            label="First Name"
            name="first_name"
            value={firstName}
            onChange={(value) => {
              handleCustomerChange(value, event);
            }}
          />
          <TextField
            type="text"
            label="Last Name"
            value={lastName}
            name="last_name"
            onChange={(value) => handleCustomerChange(value, event)}
          />
        </FormLayout.Group>

        <BirthdayDate
          date={birthday}
          onChange={(value, event) => handleCustomerChange(value, event)}
        />

        <TextField
          type="email"
          label="Email"
          value={email}
          name="email"
          onChange={(value) => handleCustomerChange(value, event)}
        />
        <TextField
          type="text"
          label="Phone Number"
          value={phone}
          name="phone"
          onChange={(value) => handleCustomerChange(value, event)}
        />
        <Checkbox
          label="Customer accepts marketing promotions"
          checked={marketing}
          name="accepts_marketing"
          onChange={(value) => handleCustomerChange(value, event)}
        />
      </FormLayout>
    </Card>
  );
};

AddOverview.defaultProps = {
  firstName: '',
  lastName: '',
  email: '',
};

AddOverview.propTypes = {
  firstName: PropTypes.string.isRequired,
  lastName: PropTypes.string.isRequired,
  birthday: PropTypes.any,
  email: PropTypes.string.isRequired,
  phone: PropTypes.string,
  marketing: PropTypes.bool,
  handleCustomerChange: PropTypes.func.isRequired,
};

export default AddOverview;