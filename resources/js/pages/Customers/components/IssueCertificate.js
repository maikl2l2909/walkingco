import React from 'react';
import PropTypes from 'prop-types';
import {FormLayout, Select, Checkbox} from "@shopify/polaris";

const IssueCertificate = ({certificate, handleCertificate}) => {
  return (
    <FormLayout>
      <Select
        label="Amount"
        id="amount"
        options={[
          {label: '$20 Customer Loyalty Reward', value: '20'},
          {label: 'Free Pair of Shoes Up To $140', value: '140'}
        ]}
        onChange={(value, id) => handleCertificate(value, id)}
        value={certificate.amount}
      />
      <Checkbox
        label="Update redeemed points"
        id="updateRedeemed"
        checked={certificate.updateRedeemed}
        onChange={(value, id) => handleCertificate(value, id)}
      />
    </FormLayout>
  );
};

IssueCertificate.propTypes = {
  certificate: PropTypes.object.isRequired,
  handleCertificate: PropTypes.func.isRequired,
};

export default IssueCertificate;