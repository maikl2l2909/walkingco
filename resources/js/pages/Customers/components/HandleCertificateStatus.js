import React from 'react';
import PropTypes from 'prop-types';
import {FormLayout, Select, TextField} from "@shopify/polaris";

const HandleCertificateStatus = ({certificate, handleCertificate}) => {
  return (
    <FormLayout>
      <Select
        label="Status"
        id="status"
        options={[
          {label: 'Redeemed', value: 'redeemed'},
          {label: 'Removed', value: 'removed'},
        ]}
        onChange={(value, id) => handleCertificate(value, id)}
        value={certificate.status}
      />
      <TextField
        id="note"
        label="Note"
        value={certificate.note}
        onChange={(value, id) => handleCertificate(value, id)}
        multiline={3}
      />
    </FormLayout>
  );
};

HandleCertificateStatus.propTypes = {
  certificate: PropTypes.object.isRequired,
  handleCertificate: PropTypes.func.isRequired,
};

export default HandleCertificateStatus;