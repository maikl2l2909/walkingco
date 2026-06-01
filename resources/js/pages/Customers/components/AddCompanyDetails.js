import React from 'react';
import PropTypes from 'prop-types';
import {
  Card,
  FormLayout,
  Select,
  TextField,
} from '@shopify/polaris';

const AddCompanyDetails = ({
                             storeId,
                             employeeId,
                             shopIds,
                             handleCompanyChange,
                           }) => {

  return (
    <Card sectioned>
      <FormLayout>
        <FormLayout.Group>
          <Select
            label="Store ID"
            options={shopIds}
            value={storeId}
            name="store_id"
            onChange={(value) => handleCompanyChange(value, event)}
          />
          <TextField
            type="text"
            label="Employee ID"
            value={employeeId}
            name="employee_id"
            onChange={(value) => handleCompanyChange(value, event)}
          />
        </FormLayout.Group>
      </FormLayout>
    </Card>
  );
};

AddCompanyDetails.propTypes = {
  storeId: PropTypes.string,
  employeeId: PropTypes.string,
  shopIds: PropTypes.array.isRequired,
  handleCompanyChange: PropTypes.func.isRequired,
};

export default AddCompanyDetails;
    